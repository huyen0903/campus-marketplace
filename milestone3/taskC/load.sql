-- Run from this directory: mysql --show-warnings --local-infile=1 -u USER -p DATABASE < load.sql
-- This resets all Campus Marketplace data in the selected database.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
TRUNCATE TABLE Report; TRUNCATE TABLE `Transaction`; TRUNCATE TABLE Message; TRUNCATE TABLE Conversation;
TRUNCATE TABLE Listing; TRUNCATE TABLE Category; TRUNCATE TABLE `User`;
SET FOREIGN_KEY_CHECKS=1;
LOAD DATA LOCAL INFILE 'users.csv' INTO TABLE `User` CHARACTER SET utf8mb4 FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\n' IGNORE 1 LINES (UserID,DisplayName,Email,Role,Status,CreatedAt);
LOAD DATA LOCAL INFILE 'categories.csv' INTO TABLE Category CHARACTER SET utf8mb4 FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\n' IGNORE 1 LINES (CategoryID,CategoryName,@ParentCategoryID,Description) SET ParentCategoryID=NULLIF(@ParentCategoryID,'');
LOAD DATA LOCAL INFILE 'listings.csv' INTO TABLE Listing CHARACTER SET utf8mb4 FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\n' IGNORE 1 LINES (ListingID,SellerID,CategoryID,Title,Description,Price,ItemCondition,Status,CreatedAt,UpdatedAt);
LOAD DATA LOCAL INFILE 'conversations.csv' INTO TABLE Conversation CHARACTER SET utf8mb4 FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\n' IGNORE 1 LINES (ConversationID,ListingID,BuyerID,CreatedAt);
LOAD DATA LOCAL INFILE 'messages.csv' INTO TABLE Message CHARACTER SET utf8mb4 FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\n' IGNORE 1 LINES (MessageID,ConversationID,SenderID,Body,@OfferAmount,@OfferStatus,SentAt) SET OfferAmount=NULLIF(@OfferAmount,''),OfferStatus=NULLIF(@OfferStatus,'');
LOAD DATA LOCAL INFILE 'transactions.csv' INTO TABLE `Transaction` CHARACTER SET utf8mb4 FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\n' IGNORE 1 LINES (TransactionID,ListingID,ConversationID,BuyerID,SellerID,SalePrice,CompletedAt);
LOAD DATA LOCAL INFILE 'reports.csv' INTO TABLE Report CHARACTER SET utf8mb4 FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\n' IGNORE 1 LINES (ReportID,ReporterID,@TargetListingID,@TargetUserID,Reason,Status,@ResolvedBy,@ResolutionAction,CreatedAt,@ResolvedAt) SET TargetListingID=NULLIF(@TargetListingID,''),TargetUserID=NULLIF(@TargetUserID,''),ResolvedBy=NULLIF(@ResolvedBy,''),ResolutionAction=NULLIF(@ResolutionAction,''),ResolvedAt=NULLIF(@ResolvedAt,'');
SELECT 'User' Entity, COUNT(*) RowsLoaded FROM `User` UNION ALL SELECT 'Category',COUNT(*) FROM Category UNION ALL SELECT 'Listing',COUNT(*) FROM Listing UNION ALL SELECT 'Conversation',COUNT(*) FROM Conversation UNION ALL SELECT 'Message',COUNT(*) FROM Message UNION ALL SELECT 'Transaction',COUNT(*) FROM `Transaction` UNION ALL SELECT 'Report',COUNT(*) FROM Report;

-- Expected: zero. Each sale must agree with the listing, conversation and accepted offer.
SELECT COUNT(*) AS InvalidSales
FROM `Transaction` t
JOIN Listing l ON l.ListingID = t.ListingID
JOIN Conversation c ON c.ConversationID = t.ConversationID
WHERE l.Status <> 'sold' OR t.SellerID <> l.SellerID OR t.BuyerID <> c.BuyerID
   OR c.ListingID <> t.ListingID OR t.SalePrice <= 0
   OR NOT EXISTS (
       SELECT 1 FROM Message m
       WHERE m.ConversationID = t.ConversationID
         AND m.SenderID = t.BuyerID
         AND m.OfferStatus = 'accepted'
         AND m.OfferAmount = t.SalePrice
         AND m.SentAt <= t.CompletedAt
   );
