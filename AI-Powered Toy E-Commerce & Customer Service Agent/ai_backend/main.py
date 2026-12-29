import json
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import StreamingResponse
from pydantic import BaseModel

from agent import stream_agent_response

app = FastAPI(title="Smiles and Sunshine AI Customer Service")

# 允许原 PHP 站点（同主机不同端口）调用
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],   # 生产环境请改成实际前端地址
    allow_methods=["*"],
    allow_headers=["*"],
)


class ChatRequest(BaseModel):
    message: str
    customer_id: int
    history: list[dict] = []   # [{"role": "human/ai", "content": "..."}]


def sse_pack(event_type: str, data) -> str:
    """把事件打包成 SSE 帧。data 可以是字符串或 dict。"""
    payload = json.dumps(
        {"type": event_type, "content": data}, ensure_ascii=False
    )
    return f"data: {payload}\n\n"


@app.post("/api/chat/stream")
async def chat_stream(req: ChatRequest):
    async def event_generator():
        # 把前端传来的历史转换成 LangChain 消息对象
        from langchain_core.messages import HumanMessage, AIMessage

        history = []
        for item in req.history[-10:]:   # 只带最近 10 轮，控制上下文长度
            if item.get("role") == "human":
                history.append(HumanMessage(content=item.get("content", "")))
            elif item.get("role") == "ai":
                history.append(AIMessage(content=item.get("content", "")))

        async for evt_type, payload in stream_agent_response(
            req.message, req.customer_id, history
        ):
            yield sse_pack(evt_type, payload)

        yield sse_pack("done", "")

    return StreamingResponse(
        event_generator(),
        media_type="text/event-stream",
        headers={
            "Cache-Control": "no-cache",
            "X-Accel-Buffering": "no",   # 关闭 Nginx 缓冲，保证逐字到达
        },
    )


@app.get("/health")
async def health():
    return {"status": "ok"}