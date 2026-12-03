# Book Reservation

A Web Development 2 coursework project built with PHP, HTML, CSS and MySQL. Users can register, sign in, search the library catalogue, book available titles and cancel their own reservations.

## Project structure

- Database schema and sample data ([book_reservation.sql](database/book_reservation.sql))
- Website requirements and source data ([PROJECT_BRIEF.md](docs/PROJECT_BRIEF.md))
- Original assignment ([assignment2026.docx](docs/assignment2026.docx))
- Catalogue and search ([index.php](index.php))
- Sign-in and registration ([login.php](login.php), [register.php](register.php))
- Reservation and cancellation ([reserve.php](reserve.php), [reservations.php](reservations.php), [cancel_reservation.php](cancel_reservation.php))
- Shared PHP files in `includes/` and styles in `assets/`

## Import the database in XAMPP

1. Start Apache and MySQL from the XAMPP control panel.
2. Open [phpMyAdmin](http://localhost/phpmyadmin/) and select the **Import** tab at the server level.
3. Select [database/book_reservation.sql](database/book_reservation.sql) and run the import. The script creates the `book_reservation` database and loads the sample data. The import requires a database without any existing project tables. If those tables already exist, back up your data before reimporting.
4. Open `book_reservation` and check the table counts. A fresh import should contain 3 rows in `users`, 8 in `categories`, 14 in `books` and 2 in `reservations`.

## Run the application in XAMPP

Once the database is imported and both services are running, open [Book Reservation on localhost](http://localhost/WebDev2_Project/). The connection defaults to the local XAMPP MySQL server and the `book_reservation` database. If your connection settings differ, set `BOOK_DB_HOST`, `BOOK_DB_NAME`, `BOOK_DB_USER` and `BOOK_DB_PASSWORD` in the PHP environment as needed.

Sign in with the sample account `tommy100` and password `123456`, or create a new account. Open the home page again to check that the session keeps you signed in. Sign out and verify that opening the home page sends you back to sign-in.

On the catalogue page, search by part of a title or author name, select a category, or combine the fields. The catalogue displays up to four books per page and keeps your filters when you move between pages.

Select **Reserve** on an available book. Open **My reservations** in the header to see your bookings and their dates. Select **Cancel reservation** and confirm the cancellation to make the book available again.

## Demo checklist

1. Sign in with the sample account or create a new account.
2. Search for `cook` under **Title** and select **Cookery**. Clear the filters and use **Next** to see how the catalogue is split across pages.
3. Reserve an available book and check that its card shows **Reserved**. Open **My reservations** and check the booking date.
4. Confirm the cancellation and check that the book is available again in the catalogue.

## AI assistance

ChatGPT assisted with implementation, debugging and testing. It helped turn a hand-drawn catalogue layout into responsive cards, align the registration fields and refine the feedback shown after booking or cancellation.
