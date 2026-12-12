
# Campus Marketplace

A full-stack marketplace web application designed for university
students to buy, sell, and exchange items within their campus community.

Developed as an individual project for CSC 261: Database Systems
at the University of Rochester.

## Key Features

- **Marketplace Browsing:** Search and filter listings by keyword,
  category, price range, and item condition.
- **Listing Management:** Create, update, and manage product listings.
- **Messaging & Offers:** Communicate with sellers, negotiate prices,
  and submit purchase offers.
- **Transaction Management:** Accept offers and record completed sales
  while preventing duplicate transactions.
- **Moderation:** Report inappropriate listings or users and manage
  reports through a moderator interface.
- **Role-Based Demo:** Explore buyer, seller, and moderator workflows.

## Tech Stack

| Layer | Technologies |
|---|---|
| Frontend | HTML, CSS |
| Backend | PHP |
| Database | MySQL / MariaDB |
| Database Connectivity | PHP PDO |
| Synthetic Data Generation | Python |
| Hosting | InfinityFree |
| Version Control | Git, GitHub |

## Database Design

The relational database consists of seven interconnected tables
with 1,553 initial synthetic records.

| Entity | Initial Records |
|---|---:|
| User | 150 |
| Category | 8 |
| Listing | 400 |
| Conversation | 250 |
| Message | 600 |
| Transaction | 120 |
| Report | 25 |
| **Total** | **1,553** |

The database implements:

- Relational schema design and normalization
- Primary and foreign key constraints
- Referential integrity
- CHECK and UNIQUE constraints
- Prepared SQL statements
- Transaction management and rollback
- Data consistency validation
- Prevention of multiple completed sales for the same listing

## Project Structure

- [Task A](milestone3/TaskA.pdf) — Relational design and normalization
- [Task B](milestone3/taskB/index.html) — Static website prototype
- [Task C](milestone3/taskC/readme.txt) — Database schema, synthetic
  data generation, and setup
- [Task D](milestone3/taskD/) — Full-stack PHP application

## Run Locally

### Prerequisites

- PHP with PDO MySQL enabled
- MySQL or MariaDB
- Python 3 (optional, for regenerating synthetic data)

### Setup

1. Clone this repository.
2. Create a dedicated development database.
3. Follow the database setup instructions in Task C.
4. Configure the following environment variables:

   - `CM_DSN`
   - `CM_DB_USER`
   - `CM_DB_PASSWORD`

5. From the repository root, start the PHP development server:

   ```sh
   php -S 127.0.0.1:8000 -t milestone3/taskD
   ```

6. Open http://127.0.0.1:8000 in your browser.

Expand **Demo Account** to switch between available roles.

## Author

**Huyen (Grace) Pham**

University of Rochester

[GitHub Profile](https://github.com/huyen0903)
