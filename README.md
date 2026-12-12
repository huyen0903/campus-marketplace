# Campus Marketplace

A University of Rochester CSC 261 project for browsing campus listings, posting items, and messaging sellers. The PHP/MySQL demo includes synthetic fixtures and a role selector for buyer, seller, and moderator accounts.

## Project files

- [Task A](milestone3/TaskA.pdf) covers the relational design and normalization.
- [Task B](milestone3/taskB/index.html) is a static prototype you can open in a browser.
- [Task C](milestone3/taskC/readme.txt) documents the schema, CSVs, and database setup.
- [Task D](milestone3/taskD/) is the PHP application.

## Run locally

Create a dedicated development database and follow the Task C setup instructions. With PHP and PDO MySQL installed, set `CM_DSN`, `CM_DB_USER`, and `CM_DB_PASSWORD` in your local environment. From the repository root, run:

```sh
php -S 127.0.0.1:8000 -t milestone3/taskD
```

Open http://127.0.0.1:8000 and expand **Demo account** to switch roles. The role selector is intended for a classroom demo with synthetic data.
