# College Canteen Pre-Order System

Students order food, choose a pickup slot and get a token number. Staff manage the menu, slots and live orders.

Login uses **name + ID**. There is no password.

## Run on XAMPP

1. Start **Apache** and **MySQL** in XAMPP.
2. Copy the `canteen` folder into `htdocs`.
3. Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin), click **Import**, choose `canteen/database.sql`, then **Go**.
4. If MySQL has a password, set `DB_PASS` in `config/config.php`.
5. Open [http://localhost/canteen/setup.php](http://localhost/canteen/setup.php) once.
6. Open [http://localhost/canteen/login.php](http://localhost/canteen/login.php).

Staff login: name `Canteen Staff`, staff ID `STAFF01`.

Students can log in with any new name and student ID. The account is created on the first visit.

## Run with Docker (this computer)

From the `weblab` folder:

```bash
docker compose up -d
```

- App: [http://localhost:8080/login.php](http://localhost:8080/login.php)
- phpMyAdmin: [http://localhost:8081](http://localhost:8081) (user `root`, blank password)

## Test checklist

- Student login with name and ID
- Staff login opens the dashboard
- Menu search, category filter, sold-out item disabled
- Add to cart, change quantity, remove item
- Past or full slots cannot be selected
- Place order gives a token number
- Order status refreshes every 5 seconds
- Cancel only while Pending
- Reorder fills the cart again
- Staff moves Pending → Preparing → Ready → Collected
- Student rates a collected order
- Staff can add/edit/hide/sold-out menu items and upload an image
- Staff can add or update slots
- Reports date range and CSV export
- Dark mode and mobile layout

## Viva questions

1. **Why prepared statements?**  
   They keep user input separate from SQL, so values cannot change the query. This helps prevent SQL injection.

2. **Why calculate the total in PHP?**  
   Cart data in `localStorage` can be edited in the browser. The server reads prices from MySQL and builds the bill again.

3. **How are token numbers unique each day?**  
   The next token is `MAX(token_no) + 1` for today. `UNIQUE(order_date, token_no)` also blocks duplicates.

4. **Why use a transaction and `FOR UPDATE`?**  
   Two students can order at the same time. The lock makes the second request wait, so they cannot get the same token or overfill a slot.

5. **How does a cancelled order free a slot?**  
   Slot usage counts only orders whose status is not `Cancelled`.

6. **How are sessions used?**  
   After login, PHP stores `user_id`, `name`, `login_id` and `role`. Protected pages check the role before showing data.

7. **What is a CSRF token?**  
   A secret value stored in the session and sent with forms or `fetch()` requests that change data. A fake site cannot guess it.

8. **Why `htmlspecialchars()`?**  
   It turns HTML characters into plain text, so a name like `<script>` cannot run in the page.

9. **How does live status work?**  
   JavaScript calls `fetch()` every 5 seconds. The API returns the latest status from MySQL.

10. **Why check image type and size?**  
    The upload must be a real JPG, PNG, GIF or WEBP file and at most 2 MB, so a script cannot be uploaded as an image.
