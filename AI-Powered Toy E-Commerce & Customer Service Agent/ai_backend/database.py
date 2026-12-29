import os
from sqlalchemy import create_engine, text
from dotenv import load_dotenv

load_dotenv()

DATABASE_URL = (
    f"mysql+pymysql://{os.getenv('DB_USER')}:{os.getenv('DB_PASSWORD')}"
    f"@{os.getenv('DB_HOST')}:{os.getenv('DB_PORT')}/{os.getenv('DB_NAME')}"
    f"?charset=utf8mb4"
)

# pool_pre_ping 防止 MySQL 空闲连接断开
engine = create_engine(DATABASE_URL, pool_pre_ping=True, pool_recycle=3600)


def run_readonly_query(sql: str, params: dict | None = None) -> list[dict]:
    """执行只读查询。调用方只能传入 SELECT 语句。"""
    with engine.connect() as conn:
        result = conn.execute(text(sql), params or {})
        return [dict(row._mapping) for row in result.fetchall()]