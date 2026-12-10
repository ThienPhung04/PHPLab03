# Kết quả kiểm tra HTTP

URL: http://localhost/PHPLab03/

| Kiểm tra | Kết quả |
|---|---|
| T01 default open / 8 per page | PASS |
| T01 no returned cards | PASS |
| T02 electronics and all status | PASS |
| T03 SQL injection treated as text | PASS |
| T04 invalid category/status fallback | PASS |
| Array filters safe | PASS |
| Paging preserved filter | PASS |
| Paging out of range clamped | PASS |
| T05 detail invalid ID 999999 | PASS |
| T05 detail invalid ID abc | PASS |
| T05 detail invalid ID -1 | PASS |
| T05 detail invalid ID 1%20OR%201=1 | PASS |
| T05 array ID | PASS |
| T06 guest create redirects | PASS |
| FoundIt register success | PASS |
| FoundIt role injection ignored | PASS |
| FoundIt password is hash | PASS |
| FoundIt regenerate session ID | PASS |
| FoundIt register success | PASS |
| FoundIt role injection ignored | PASS |
| FoundIt password is hash | PASS |
| FoundIt regenerate session ID | PASS |
| FoundIt regenerate session ID | PASS |
| T07 invalid fields rejected | PASS |
| T07 multiple field errors | PASS |
| Invalid real/calendar date | PASS |
| Invalid real/calendar date | PASS |
| T08 missing required photo | PASS |
| T08 reject shell.jpg | PASS |
| T08 reject big-photo.jpg | PASS |
| T08 rejected uploads leave no files | PASS |
| T09 create valid/PRG | PASS |
| T09 owner from session | PASS |
| New item always open | PASS |
| Random filename | PASS |
| Guest email private in HTML | PASS |
| Logged-in user sees contact email | PASS |
| T10 other user GET edit | PASS |
| Other user POST edit | PASS |
| T11 other user item_delete.php | PASS |
| T12 GET item_delete.php | PASS |
| T12 missing token item_delete.php | PASS |
| T11 other user item_status.php | PASS |
| T12 GET item_status.php | PASS |
| T12 missing token item_status.php | PASS |
| Forbidden requests do not mutate | PASS |
| T13 mark returned | PASS |
| T13 DB status | PASS |
| T13 hidden from default open search | PASS |
| Returned filter finds record | PASS |
| Owner edit with replacement photo | PASS |
| Edit cannot change owner | PASS |
| Old image removed after edit | PASS |
| New image exists | PASS |
| Owner edit can retain image | PASS |
| Invalid edit keeps record/photo | PASS |
| Image preserved on invalid edit | PASS |
| T15 normal user admin gate | PASS |
| Admin cannot change own role | PASS |
| Admin promote user | PASS |
| Role promotion effective without relogin | PASS |
| Role demotion effective without relogin | PASS |
| T14 admin deletes other user item | PASS |
| T14 deleted from database | PASS |
| T14 image deleted | PASS |
| Profile update own user/avatar | PASS |
| Profile forged ID ignored | PASS |
| Avatar stored under random name | PASS |
| My items not another user list | PASS |
| Logout GET rejected | PASS |
| Logout requires CSRF | PASS |
| Logout POST success | PASS |
| After logout profile redirects | PASS |
| MiniShop initial 6 cards | PASS |
| MiniShop q chuot | PASS |
| MiniShop SQL injection literal | PASS |
| MiniShop sort whitelist | PASS |
| MiniShop page 2 | PASS |
| MiniShop register success | PASS |
| MiniShop role injection ignored | PASS |
| MiniShop password is hash | PASS |
| MiniShop regenerate session ID | PASS |
| MiniShop user forbidden product_create.php | PASS |
| MiniShop user forbidden admin_users.php | PASS |
| MiniShop user forbidden product_edit.php?id=1 | PASS |
| MiniShop guest redirect admin page | PASS |
| MiniShop login generic error | PASS |
| MiniShop regenerate session ID | PASS |
| MiniShop invalid text reports 3 errors | PASS |
| MiniShop no INSERT when invalid | PASS |
| MiniShop rejects fake JPG | PASS |
| MiniShop valid create | PASS |
| MiniShop invalid edit 404 | PASS |
| MiniShop edit | PASS |
| MiniShop edited price | PASS |
| MiniShop removed old image | PASS |
| MiniShop GET delete 405 | PASS |
| MiniShop delete missing token 403 | PASS |
| MiniShop user cannot POST delete | PASS |
| MiniShop delete product | PASS |
| MiniShop product deleted | PASS |
