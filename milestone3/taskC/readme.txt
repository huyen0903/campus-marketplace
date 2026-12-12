Campus Marketplace Task C — Grace Pham

Prerequisites
Use an existing, dedicated project or scratch database on a server that
enforces CHECK constraints and supports InnoDB, utf8mb4, and LOCAL INFILE.
The database user needs permission to create, drop, and load the tables.
Tested with MariaDB 10.11.20. The database must exist before running create.sql.

From this taskC directory, in a shell:
  mysql --show-warnings -u USER -p DATABASE < create.sql
  mysql --show-warnings --local-infile=1 -u USER -p DATABASE < load.sql

Run load.sql after create.sql succeeds. Paths are relative to the client's
working directory. create.sql drops the seven project tables if present.
load.sql clears those tables before loading the fixtures. Use a disposable
database when testing and keep these scripts away from data you want to retain.
The mariadb client may be used in place of mysql.

Both the server and client must allow LOCAL INFILE. Check the server setting
with SHOW GLOBAL VARIABLES LIKE 'local_infile'; ask the administrator if it
is disabled. The client option is --local-infile=1.

Data source and transformations
All data is synthetic. Run python generate_data.py from taskC to recreate the
CSV files with Python 3. The generator emits UTF-8 CSVs with headers and LF
line endings. load.sql maps blank optional fields to SQL NULL and loads
parents before their dependent tables. Listing 1 is a sold microwave; active
microwaves are also available under Appliances.

The generator links each sale to its conversation's accepted offer and uses
the offer amount as the sale price. Demo seller 3 owns listing 249. Buyer 10
has a $30 pending offer and buyer 11 has a $35 pending offer on that listing.
Listing 400 belongs to seller 3 and has no conversation or report dependents,
so it can demonstrate physical deletion. There are open and closed reports.

Schema compatibility
The category parent foreign key requires an existing parent. Categories are
seeded and have no edit workflow. Preserve an acyclic hierarchy when changing
seed data. Party, report-target, and resolving-admin FKs use default restrictive
referential actions so their columns can participate in CHECK constraints
without the MariaDB error caused by ON UPDATE CASCADE on those columns.

Verification
Both a clean create/load and a second create/load on the same MariaDB 10.11.20
scratch database succeeded without warnings. The load summary should contain:
  User 150, Category 8, Listing 400, Conversation 250, Message 600,
  Transaction 120, Report 25.
The final query should print InvalidSales = 0. The competing offers for
listing 249 were also verified in the scratch database.
