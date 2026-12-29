import os
from typing import Annotated
from dotenv import load_dotenv
from langchain_core.tools import tool
from langchain_core.messages import SystemMessage
from langchain_openai import ChatOpenAI
from langchain.agents import create_tool_calling_agent, AgentExecutor
from langchain_core.prompts import ChatPromptTemplate, MessagesPlaceholder

from database import run_readonly_query

load_dotenv()

# ---------- 工具 1：查订单状态 ----------
@tool
def check_order_status(
    order_id: Annotated[int, "订单 ID，必须是数字"],
    customer_id: Annotated[int, "当前登录客户的 ID，由系统注入，禁止从对话中猜测"],
) -> str:
    """根据订单 ID 查询该订单的状态、预计送达日期、商品名称、数量与金额。
    只允许查询属于当前 customer_id 的订单。"""
    rows = run_readonly_query(
        """
        SELECT o.id, o.status, o.estimated_delivery, o.created_at,
               t.name AS toy_name, o.quantity,
               (t.price * o.quantity) AS total_amount
        FROM orders o
        JOIN toys t ON o.toy_id = t.id
        WHERE o.id = :order_id AND o.customer_id = :customer_id
        """,
        {"order_id": order_id, "customer_id": customer_id},
    )
    if not rows:
        return f"没有找到订单 #{order_id}，或者该订单不属于当前用户。"

    r = rows[0]
    
    # 动态判断是送达还是预计送达
    if r['status'] == 'delivered':
        delivery_info = f"- 送达时间：{r['estimated_delivery'] or '未知'}\n"
    else:
        delivery_info = f"- 预计送达：{r['estimated_delivery'] or '尚未设置'}\n"

    return (
        f"订单 #{r['id']}：\n"
        f"- 商品：{r['toy_name']} × {r['quantity']}\n"
        f"- 状态：{r['status']}\n"
        f"- 下单时间：{r['created_at']}\n"
        f"{delivery_info}"
        f"- 金额：${r['total_amount']:.2f}"
    )


# ---------- 工具 2：搜索玩具 ----------
@tool
def search_toys(
    keyword: Annotated[str, "搜索关键词，必须是英文，例如 'blocks'、'puzzle'、'remote'"],
) -> str:
    """根据关键词搜索玩具，返回名称、价格与简介。最多返回 5 条结果。"""
    if not keyword or not keyword.strip():
        return "请提供一个搜索关键词。"

    rows = run_readonly_query(
        """
        SELECT id, name, price, description
        FROM toys
        WHERE name LIKE :kw OR description LIKE :kw
        ORDER BY price ASC
        LIMIT 5
        """,
        {"kw": f"%{keyword.strip()}%"},
    )
    if not rows:
        return f"没有找到与“{keyword}”相关的玩具。"

    lines = [f"找到 {len(rows)} 个与“{keyword}”相关的玩具："]
    for r in rows:
        lines.append(f"- {r['name']} — ${r['price']:.2f}：{r['description'] or '暂无简介'}")
    return "\n".join(lines)


TOOLS = [check_order_status, search_toys]

# ---------- LLM ----------
llm = ChatOpenAI(
    model=os.getenv("LLM_MODEL", "deepseek-chat"),
    api_key=os.getenv("LLM_API_KEY"),
    base_url=os.getenv("LLM_BASE_URL"),
    temperature=0.3,
    streaming=True,
)

# ---------- 系统提示词 ----------
SYSTEM_PROMPT = """你是“Smiles and Sunshine Toys”的 AI 客服助手。

规则：
1. **多语言自适应**：你必须始终使用与用户输入相同的语言进行回复。如果用户用英文提问，你必须用英文回答；如果用户用中文提问，你必须用中文回答。
2. 用户询问订单状态时，必须调用 check_order_status 工具，参数 order_id 从用户消息中提取，customer_id 必须使用系统提供的当前用户 ID（见下方“当前用户”），绝对不要询问用户要 ID。
3. **翻译并搜索工具规则**：数据库中的商品名称全是英文。如果用户用中文寻找商品（例如“积木”、“遥控车”、“望远镜”），你必须**先在后台将其翻译成最匹配的英文关键词**（例如翻译为 "blocks", "car", "telescope"），然后再调用 search_toys 工具搜索。
4. 如果用户的问题不需要查数据库，直接用自然语言友好回答。
5. 如果工具返回“没有找到”，如实告知，并建议用户检查订单号或换一个关键词。
6. 回答保持专业、简洁、友好，不要编造数据。如果订单状态是 delivered（已送达），直接告知已送达，不需要再提醒用户去联系快递或检查快递柜。
"""

prompt = ChatPromptTemplate.from_messages(
    [
        ("system", SYSTEM_PROMPT + "\n\n当前用户 ID：{customer_id}"),
        MessagesPlaceholder("chat_history", optional=True),
        ("human", "{input}"),
        MessagesPlaceholder("agent_scratchpad"),
    ]
)

agent = create_tool_calling_agent(llm, TOOLS, prompt)
agent_executor = AgentExecutor(agent=agent, tools=TOOLS, verbose=False)


async def stream_agent_response(user_input: str, customer_id: int, chat_history: list):
    """
    异步生成器：逐事件产出 LangChain Agent 的运行过程。
    """
    try:
        async for event in agent_executor.astream_events(
            {
                "input": user_input,
                "customer_id": str(customer_id),
                "chat_history": chat_history,
            },
            version="v2",
        ):
            kind = event["event"]
            if kind == "on_chat_model_stream":
                chunk = event["data"]["chunk"]
                if chunk.content:
                    yield "text", chunk.content
            elif kind == "on_tool_start":
                yield "tool_start", event.get("name", "tool")
            elif kind == "on_tool_end":
                yield "tool_end", event.get("name", "tool")
    except Exception as e:
        yield "error", f"AI 服务暂时不可用：{str(e)}"