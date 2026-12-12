-- Campus Marketplace schema: InnoDB, utf8mb4, and enforced CHECK constraints.
-- Reset only a dedicated project or scratch database.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS Report, `Transaction`, Message, Conversation, Listing, Category, `User`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `User` (
  UserID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  DisplayName VARCHAR(100) NOT NULL,
  Email VARCHAR(255) NOT NULL UNIQUE,
  Role ENUM('student','admin') NOT NULL DEFAULT 'student',
  Status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Category (
  CategoryID SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  CategoryName VARCHAR(80) NOT NULL UNIQUE,
  ParentCategoryID SMALLINT UNSIGNED NULL,
  Description VARCHAR(255) NULL,
  CONSTRAINT fk_category_parent FOREIGN KEY (ParentCategoryID) REFERENCES Category(CategoryID) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Listing (
  ListingID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  SellerID INT UNSIGNED NOT NULL,
  CategoryID SMALLINT UNSIGNED NOT NULL,
  Title VARCHAR(160) NOT NULL,
  Description TEXT NOT NULL,
  Price DECIMAL(10,2) NOT NULL,
  ItemCondition ENUM('new','like_new','good','fair') NOT NULL,
  Status ENUM('active','sold','removed','flagged') NOT NULL DEFAULT 'active',
  CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UpdatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_listing_seller FOREIGN KEY (SellerID) REFERENCES `User`(UserID) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_listing_category FOREIGN KEY (CategoryID) REFERENCES Category(CategoryID) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_listing_price CHECK (Price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Conversation (
  ConversationID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ListingID INT UNSIGNED NOT NULL,
  BuyerID INT UNSIGNED NOT NULL,
  CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_conversation_listing_buyer (ListingID, BuyerID),
  CONSTRAINT fk_conversation_listing FOREIGN KEY (ListingID) REFERENCES Listing(ListingID) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_conversation_buyer FOREIGN KEY (BuyerID) REFERENCES `User`(UserID) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Message (
  MessageID BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ConversationID INT UNSIGNED NOT NULL,
  SenderID INT UNSIGNED NOT NULL,
  Body TEXT NOT NULL,
  OfferAmount DECIMAL(10,2) NULL,
  OfferStatus ENUM('pending','accepted','rejected','withdrawn') NULL,
  SentAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_message_conversation FOREIGN KEY (ConversationID) REFERENCES Conversation(ConversationID) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_message_sender FOREIGN KEY (SenderID) REFERENCES `User`(UserID) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_message_offer CHECK (
    (OfferAmount IS NULL AND OfferStatus IS NULL) OR
    (OfferAmount IS NOT NULL AND OfferAmount > 0 AND OfferStatus IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `Transaction` (
  TransactionID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ListingID INT UNSIGNED NOT NULL UNIQUE,
  ConversationID INT UNSIGNED NOT NULL UNIQUE,
  BuyerID INT UNSIGNED NOT NULL,
  SellerID INT UNSIGNED NOT NULL,
  SalePrice DECIMAL(10,2) NOT NULL,
  CompletedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_transaction_listing FOREIGN KEY (ListingID) REFERENCES Listing(ListingID) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_transaction_conversation FOREIGN KEY (ConversationID) REFERENCES Conversation(ConversationID) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_transaction_buyer FOREIGN KEY (BuyerID) REFERENCES `User`(UserID),
  CONSTRAINT fk_transaction_seller FOREIGN KEY (SellerID) REFERENCES `User`(UserID),
  CONSTRAINT chk_transaction_price CHECK (SalePrice > 0),
  CONSTRAINT chk_transaction_parties CHECK (BuyerID <> SellerID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Report (
  ReportID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ReporterID INT UNSIGNED NOT NULL,
  TargetListingID INT UNSIGNED NULL,
  TargetUserID INT UNSIGNED NULL,
  Reason VARCHAR(1000) NOT NULL,
  Status ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
  ResolvedBy INT UNSIGNED NULL,
  ResolutionAction ENUM('none','listing_flagged','listing_removed','user_suspended','user_reinstated') NULL,
  CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ResolvedAt DATETIME NULL,
  CONSTRAINT fk_report_reporter FOREIGN KEY (ReporterID) REFERENCES `User`(UserID) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_report_listing FOREIGN KEY (TargetListingID) REFERENCES Listing(ListingID),
  CONSTRAINT fk_report_user FOREIGN KEY (TargetUserID) REFERENCES `User`(UserID),
  CONSTRAINT fk_report_admin FOREIGN KEY (ResolvedBy) REFERENCES `User`(UserID),
  CONSTRAINT chk_report_one_target CHECK ((TargetListingID IS NOT NULL) <> (TargetUserID IS NOT NULL)),
  CONSTRAINT chk_report_resolution CHECK ((Status='open' AND ResolvedBy IS NULL AND ResolutionAction IS NULL AND ResolvedAt IS NULL) OR (Status<>'open' AND ResolvedBy IS NOT NULL AND ResolutionAction IS NOT NULL AND ResolvedAt IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
