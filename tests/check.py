"""Локальный интеграционный тест на отдельной учебной БД. Требуется Python 3.9+."""

import html
import json
import os
import re
import secrets
import sys
from pathlib import Path
from http.cookiejar import CookieJar
from urllib.request import build_opener, HTTPCookieProcessor
from urllib.parse import urlparse, urlencode
from urllib.error import HTTPError

origin = "http://127.0.0.1:" + str(int(sys.argv[1]) if len(sys.argv) > 1 else 8080)
token = secrets.token_hex(4)
picture = (Path(__file__).resolve().parents[1] / "web/img/uchan0.jpg").read_bytes()


class Client:
    def __init__(self):
        self.open = build_opener(HTTPCookieProcessor(CookieJar()))
        self.csrf = ""

    def send(self, path, values=None, files=(), status=200):
        data = None
        if values is not None:
            data = {"_csrf": self.csrf, **values}
        try:
            if files:
                from urllib.request import Request

                boundary = "----atlas" + secrets.token_hex(12)
                payload = b""
                for k, v in data.items():
                    payload += f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
                for k in files:
                    content = picture
                    if isinstance(k, tuple):
                        k, content = k
                    payload += (
                        f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"; filename="place.jpg"\r\nContent-Type: image/jpeg\r\n\r\n'.encode()
                        + content
                        + b"\r\n"
                    )
                payload += f"--{boundary}--\r\n".encode()
                resp = self.open.open(
                    Request(
                        origin + path,
                        data=payload,
                        headers={"Content-Type": "multipart/form-data; boundary=" + boundary},
                    ),
                    timeout=20,
                )
            else:
                resp = self.open.open(
                    origin + path,
                    urlencode(data).encode() if data is not None else None,
                    timeout=20,
                )
        except HTTPError as err:
            resp = err
        body = resp.read().decode()
        self.path = resp.geturl().removeprefix(origin)
        assert resp.code == status, (path, resp.code, body[:220])
        form = re.search(r'name="_csrf" value="([^"]+)"', body)
        if form:
            self.csrf = html.unescape(form.group(1))
        if path.startswith("/api/"):
            assert "application/json" in resp.headers.get("Content-Type", "")
            return json.loads(body)
        return body

    def login(self, role, password):
        self.send("/login")
        self.send("/login", {"email": role + "@atlas.test", "password": password})
        assert self.path == ("/admin" if role == "admin" else "/profile"), self.path

    def revision(self, path):
        page = self.send(path)
        field = re.search(r'name="revision" value="([^"]+)"', page)
        assert field, path
        return field[1]

    def crud(self, table, action, data, key="", files=()):
        path = "/admin/" + table + "/" + action + ("?" + key if key else "")
        if action in ("update", "delete"):
            form = path.replace("/delete?", "/view?")
            data = {**data, "revision": self.revision(form)}
        response = self.send(path, data, files)
        if action != "delete":
            assert "/view?" in self.path, (path, self.path, re.sub("<[^>]*>", " ", response)[-900:])
            return urlparse(self.path).query
        assert "Запись удалена" in response, (path, self.path)


guest = Client()
admin = Client()
user = Client()
guest.send("/admin")
assert guest.path == "/login"
user.login("user", os.getenv("USER_PASSWORD", "AtlasGuest!2026"))
user.send("/admin", status=403)
user.send("/admin/attraction/create", status=403)
admin.login("admin", os.getenv("ADMIN_PASSWORD", "AtlasAdmin!2026"))
admin.send("/admin/attraction/delete?id=1", status=405)
print("OK 01. Доступ трёх ролей и запрет удаления по GET")

base = guest.send("/api/attractions")
assert base["total"] >= 6 and "password_hash" not in str(base)
assert len(guest.send("/api/categories")) >= 5 and len(guest.send("/api/regions")) >= 2
assert guest.send("/api/attractions/1")["photos"]
assert (
    guest.send("/api/attractions?region_id=2&category_id=1&q=" + urlencode({"q": "эльбрус"})[2:])[
        "total"
    ]
    == 1
)
assert len(guest.send("/api/attractions?limit=1&page=2")["items"]) == 1
assert len(guest.send("/api/map")["features"]) == base["total"]
assert guest.send("/api/map")["features"][0]["geometry"]["coordinates"] == [42.44861, 43.34583]
guest.send("/api/attractions?limit=100", status=400)
guest.send("/api/attractions/99999999", status=404)
print("OK 02. Пять запросов, фильтрация, постраничная выдача, координаты и коды 400/404")

admin.send("/admin/category/create")
keys = {}
for t in ["region", "category"]:
    data = {"name": "Тест " + token, "slug": "test-" + token}
    keys[t] = admin.crud(t, "create", data)
    admin.crud(t, "update", {**data, "name": "Новое " + token}, keys[t])
    assert "Новое " + token in admin.send("/admin/" + t + "/view?" + keys[t])
print("OK 03. Создание, просмотр и правка справочников")

new_user = {
    "email": token + "@atlas.test",
    "password": "AtlasTrial!2026",
    "role": "user",
    "is_active": "1",
}
ukey = admin.crud("app-user", "create", new_user)
admin.crud("app-user", "update", {**new_user, "is_active": "0", "password": ""}, ukey)
assert "Заблокирован" in admin.send("/admin/app-user/view?" + ukey)
print("OK 04. Пользователь и отключение доступа")

record = {
    "name": "Вершина " + token,
    "slug": "peak-" + token,
    "description": "Контрольная запись для проверки загрузки фотографий и связей между таблицами.",
    "region_id": keys["region"].split("=")[1],
    "category_id": keys["category"].split("=")[1],
    "status": "pending",
    "latitude": "45.12",
    "longitude": "39.001",
}
invalid = admin.send(
    "/admin/attraction/create", {**record, "latitude": "91"}, ["image", "gallery[]"]
)
assert "alert-danger" in invalid
key = admin.crud("attraction", "create", record, files=["image", "gallery[]"])
aid = key.split("=")[1]
guest.send("/api/attractions/" + aid, status=404)
admin.crud("attraction", "update", {**record, "status": "published"}, key)
card = guest.send("/api/attractions/" + aid)
assert len(card["photos"]) == 1 and card["name"] == record["name"]
print("OK 05. Проверка GPS, два изображения, скрытая запись и публикация")

photo = {"alt_text": "Галерея", "sort_order": 0, "attraction_id": aid}
pkey = admin.crud("attraction-photo", "create", photo, files=["image"])
admin.crud("attraction-photo", "update", {**photo, "alt_text": "Другой ракурс"}, pkey)
assert guest.send("/api/attractions/" + aid)["photos"][0]["alt"] == "Другой ракурс"
admin.crud("attraction-photo", "delete", {}, pkey)
lst = admin.send("/admin/attraction-photo?attraction_id=" + aid)
last = re.search(r"/admin/attraction-photo/view\?id=(\d+)", lst)[1]
err = admin.send(
    "/admin/attraction-photo/delete?id=" + last,
    {"revision": admin.revision("/admin/attraction-photo/view?id=" + last)},
)
assert "хотя бы одна" in err and len(guest.send("/api/attractions/" + aid)["photos"]) == 1
print("OK 06. Порядок изображений и запрет удаления последнего фото")

fav = {"user_id": ukey.split("=")[1], "attraction_id": aid}
fkey = admin.crud("favorite", "create", fav)
fkey = admin.crud("favorite", "update", {**fav, "attraction_id": "1"}, fkey)
admin.crud("favorite", "delete", {}, fkey)
user.send("/attractions/" + record["slug"])
user.send("/favorites/" + aid, {"saved": "1"})
assert token in user.send("/favorites")
user.send("/favorites/" + aid, {"saved": "0"})
assert token not in user.send("/favorites")
print("OK 07. Составной ключ и личное избранное")

admin.crud("attraction", "delete", {}, key)
guest.send("/api/attractions/" + aid, status=404)
admin.crud("app-user", "delete", {}, ukey)
for t in keys:
    admin.crud(t, "delete", {}, keys[t])
assert guest.send("/api/attractions")["total"] == base["total"]
print("OK 08. Удаление тестовых данных и проверка каталога")

new = Client()
new.send("/signup")
new.send(
    "/signup",
    {"email": token + "-author@atlas.test", "password": "A-new-user-2026", "role": "admin"},
)
new.send("/admin", status=403)
new.send("/suggestions/new")
new.send(
    "/suggestions/new",
    {**record, "category_id": "1", "region_id": "2", "status": "published", "author_id": "1"},
    ["image", "gallery[]"],
)
assert new.path == "/suggestions"
suggestions = new.send("/suggestions")
sid = re.search(r"/suggestions/(\d+)/edit", suggestions)[1]
guest.send("/api/attractions/" + sid, status=404)
user.send("/suggestions/" + sid + "/edit", status=404)
new.send(
    "/suggestions/" + sid + "/edit",
    {"name": "Тест " + token, "revision": new.revision("/suggestions/" + sid + "/edit")},
)
assert "Тест " + token in new.send("/suggestions")
admin.crud("attraction", "delete", {}, "id=" + sid)
users = admin.send("/admin/app-user?q=" + token + "-author")
uid = re.search(r"/admin/app-user/view\?id=(\d+)", users)[1]
admin.crud("app-user", "delete", {}, "id=" + uid)
print("OK 09. Регистрация, модерация, запрет редактирования чужих предложений")


def media(client, url, expected):
    try:
        response = client.open.open(origin + url, timeout=10)
    except HTTPError as err:
        response = err
    assert response.code == expected, (url, response.code)
    if expected == 200:
        assert response.headers.get_content_type() == "image/jpeg"
        assert response.read() == picture
    response.close()


big = "999999999999999999999999"
for path in (
    "/api/attractions?page=0",
    "/api/attractions?limit=51",
    "/api/attractions?q[]=123",
    "/api/attractions?region_id=" + big,
    "/api/map?category_id=abc",
):
    response = guest.send(path, status=400)
    assert set(response) == {"message", "status"} and response["status"] == 400
for path in ("/api/attractions/0", "/api/attractions/" + big, "/api/no-such-route"):
    assert guest.send(path, status=404)["status"] == 404
assert guest.send("/api/map", {}, status=405)["status"] == 405
assert guest.send("/api/attractions?q=" + token)["items"] == []
assert guest.send("/api/map?q=" + token)["features"] == []
admin.send("/admin/attraction?region_id=" + big, status=400)
admin.send("/admin/app-user?role=unknown", status=400)
user.send("/suggestions/" + big + "/edit", status=404)
print("OK 10. Ошибки фильтров, большие идентификаторы, пустые выборки и методы HTTP")

admin.send("/admin/attraction/create")
draft = {
    **record,
    "category_id": "1",
    "region_id": "2",
    "status": "pending",
    "latitude": "-90",
    "longitude": "180",
    "slug": "control-" + token,
}
pair = ["image", "gallery[]"]
for changes in [
    {"latitude": "90.000001"},
    {"longitude": "-180.000001"},
    {"longitude": "15.1234567"},
    {"region_id": big},
    {"category_id": "0"},
    {"name": "  "},
    {"description": "я" * 49},
    {"slug": "elbrus"},
]:
    page = admin.send("/admin/attraction/create", {**draft, **changes}, pair)
    assert "alert-danger" in page, changes
key = admin.crud("attraction", "create", draft, files=pair)
aid = key.split("=")[1]
path = "/admin/attraction/update?" + key
assert "-90.000000" in admin.send(path)
admin.crud("attraction", "update", {"latitude": "90", "longitude": "-180"}, key)
assert "-180.000000" in admin.send(path)
print("OK 11. Границы широты и долготы, точность, длина описания, повтор адреса")

old = admin.revision(path)
admin.crud("attraction", "update", {"latitude": "45,123456", "longitude": "39,01"}, key)
admin.send(path, {"revision": old, "name": "Устаревшее название"}, status=409)
assert "Устаревшее название" not in admin.send(path)
assert "45.123456" in admin.send(path)
admin.send("/admin/attraction/delete?" + key, {"revision": old}, status=409)
print("OK 12. Десятичная запятая и конфликт двух форм при сохранении или удалении")

draftview = admin.send("/admin/attraction/view?" + key)
images = re.findall(r'src="(/uploads/[^"]+)"', draftview)
assert len(images) == 2, images
for img in images:
    media(admin, img, 200)
    media(guest, img, 404)
    media(user, img, 404)
guest.send("/api/attractions/" + aid, status=404)
guest.send("/attractions/" + draft["slug"], status=404)
admin.crud("attraction", "update", {"status": "published"}, key)
before = guest.send("/api/attractions/" + aid)
assert before["latitude"] == 45.123456 and before["longitude"] == 39.01
for img in images:
    media(guest, img, 200)
print("OK 13. Обложка, фотографии, страница и API до и после публикации")

for files in [
    ["image", "gallery[]", ("gallery[]", b"not a photograph")],
    ["gallery[]"] * 11,
    [("image", b"invalid")],
    [("image", picture + b"0" * (5 * 1024 * 1024))],
]:
    page = admin.send(path, {"revision": admin.revision(path), "name": "Ошибка загрузки"}, files)
    assert "alert-danger" in page
    assert guest.send("/api/attractions/" + aid) == before
admin.crud("attraction", "update", {}, key, ["image"])
media(guest, before["preview"], 404)
new_card = guest.send("/api/attractions/" + aid)
media(guest, new_card["preview"], 200)
assert new_card["photos"] == before["photos"]
print("OK 14. Откат загрузки, неверный тип, превышение 5 МБ и 10 файлов, замена превью")

lst = admin.send("/admin/attraction-photo?attraction_id=" + aid)
pid = re.search(r"/admin/attraction-photo/view\?id=(\d+)", lst)[1]
ppath = "/admin/attraction-photo/update?id=" + pid
for parent in ["1", "abc", big, "0"]:
    resp = admin.send(ppath, {"attraction_id": parent, "revision": admin.revision(ppath)})
    assert "alert-danger" in resp and guest.send("/api/attractions/" + aid) == new_card
assert "alert-danger" in admin.send(
    "/admin/attraction-photo/create",
    {"attraction_id": "abc", "alt_text": "Подпись", "sort_order": 1},
    ["image"],
)
assert "alert-danger" in admin.send(
    "/admin/region/delete?id=2", {"revision": admin.revision("/admin/region/view?id=2")}
)
print("OK 15. Перенос последнего фото, неверный родитель и удаление занятой местности")

user.send("/attractions/" + draft["slug"])
for saved in ["1", "0"]:
    for _ in range(2):
        user.send("/favorites/" + aid, {"saved": saved})
    assert (token in user.send("/favorites")) == (saved == "1")
user.send("/favorites/" + aid, {"saved": "1"})
admin.crud("attraction", "update", {"status": "rejected"}, key)
assert token not in user.send("/favorites")
for img in [new_card["preview"], new_card["photos"][0]["url"]]:
    media(guest, img, 404)
admin.crud("attraction", "delete", {}, key)
assert token not in user.send("/favorites")
print("OK 16. Повторный клик, снятие с публикации, удаление и избранное")

self_path = "/admin/app-user/update?id=1"
for body in [{"is_active": "0"}, {"role": "user"}]:
    assert "alert-danger" in admin.send(self_path, {"revision": admin.revision(self_path), **body})
assert "alert-danger" in admin.send(
    "/admin/app-user/delete?id=1", {"revision": admin.revision("/admin/app-user/view?id=1")}
)
admin.send("/admin")
admin.send("/admin/region/create", {"_csrf": "", "name": "Ошибка", "slug": "fail"}, status=400)
print("OK 17. Самоблокировка, удаление администратора и запрос без CSRF")

subscriber = Client()
account = {**new_user, "email": "review-" + token + "@atlas.test"}
ukey = admin.crud("app-user", "create", account)
subscriber.send("/login")
subscriber.send("/login", {"email": account["email"].upper(), "password": account["password"]})
assert subscriber.path == "/profile"
guest.send("/signup")
assert "alert-danger" in guest.send(
    "/signup", {"email": account["email"].upper(), "password": account["password"]}
)
admin.crud("app-user", "update", {"is_active": "0"}, ukey)
subscriber.send("/profile")
assert subscriber.path == "/login"
admin.crud("app-user", "delete", {}, ukey)
print("OK 18. Повтор email без учёта регистра и прекращение доступа после блокировки")

user.send("/suggestions/new")
user.send("/suggestions/new", draft, pair)
proposal = re.search(r"/suggestions/(\d+)/edit", user.send("/suggestions"))[1]
skey = "id=" + proposal
edit = "/suggestions/" + proposal + "/edit"
imgs = re.findall(r'src="(/uploads/[^"]+)"', user.send(edit))
assert len(imgs) == 2
media(user, imgs[0], 200)
media(guest, imgs[0], 404)
admin.crud("attraction", "update", {"status": "rejected"}, skey)
user.send(
    edit, {"revision": user.revision(edit), "name": "Повторная заявка", "status": "published"}
)
assert "На проверке" in admin.send("/admin/attraction/view?" + skey)
guest.send("/api/attractions/" + proposal, status=404)
admin.crud("attraction", "update", {"status": "published"}, skey)
user.send(edit, status=404)
assert guest.send("/api/attractions/" + proposal)["name"] == "Повторная заявка"
admin.crud("attraction", "delete", {}, skey)
assert guest.send("/api/attractions")["total"] == base["total"]
print("OK 19. Отклонение, повторная заявка и запрет правок автора после публикации")
