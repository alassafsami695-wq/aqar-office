"""Generate development-only Compose settings, without replacing existing values."""
from pathlib import Path
import base64
import secrets

target = Path(__file__).resolve().parents[1] / "backend/storage/app/compose.env"
with target.open("x", encoding="ascii") as out:
    print("APP_KEY=base64:" + base64.b64encode(secrets.token_bytes(32)).decode(), file=out)
    for name in ("PLATFORM_PROXY_KEY", "DB_PASSWORD", "DB_ROOT_PASSWORD", "OBJECT_SECRET"):
        print(name + "=" + secrets.token_hex(32), file=out)
