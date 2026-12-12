"""Generate deterministic, interconnected Campus Marketplace CSV fixtures.

Run from taskC with: python generate_data.py
The output is synthetic and contains no real student data.
"""
from __future__ import annotations

import csv
import random
from datetime import datetime, timedelta
from pathlib import Path

SEED = 261
random.seed(SEED)
OUT = Path(__file__).resolve().parent
NOW = datetime(2026, 3, 1, 12, 0, 0)


def write(name, header, rows):
    with (OUT / name).open("w", newline="", encoding="utf-8") as f:
        w = csv.writer(f, lineterminator="\n")
        w.writerow(header)
        w.writerows(rows)


first = ["Avery", "Jordan", "Taylor", "Morgan", "Riley", "Cameron", "Casey", "Quinn", "Parker", "Jamie"]
last = ["Nguyen", "Smith", "Patel", "Garcia", "Kim", "Brown", "Wilson", "Davis", "Lee", "Martinez"]
users = []
for i in range(1, 151):
    role = "admin" if i in (1, 2) else "student"
    status = "suspended" if i in (149, 150) else "active"
    users.append((i, f"{first[(i-1)%10]} {last[((i-1)//10)%10]} {i}", f"user{i:03d}@campus.example", role, status, (NOW-timedelta(days=400-i)).isoformat(" ")))
write("users.csv", ["UserID", "DisplayName", "Email", "Role", "Status", "CreatedAt"], users)

categories = [
    (1, "Electronics", "", "Devices and accessories"), (2, "Appliances", "1", "Small dorm appliances"),
    (3, "Books", "", "Textbooks and reading"), (4, "Furniture", "", "Dorm and apartment furniture"),
    (5, "Clothing", "", "Clothing and accessories"), (6, "Sports", "", "Sports and outdoors"),
    (7, "Tickets", "", "Campus event tickets"), (8, "Other", "", "Everything else")]
write("categories.csv", ["CategoryID", "CategoryName", "ParentCategoryID", "Description"], categories)

adjectives = ["Compact", "Reliable", "Vintage", "Like-new", "Portable", "Classic", "Clean", "Student"]
nouns = {1:"Laptop",2:"Microwave",3:"Textbook",4:"Desk",5:"Jacket",6:"Bicycle",7:"Concert Ticket",8:"Dorm Bundle"}
conditions = ["new", "like_new", "good", "fair"]
COMPETING_LISTING = 249
COMPETING_OFFERS = {249: (10, "30.00"), 250: (11, "35.00")}
listings = []
for i in range(1, 401):
    cat = ((i-1) % 8) + 1
    seller = 3 + ((i * 7) % 145)
    title = f"{adjectives[i%8]} {nouns[cat]} #{i}"
    if i == 1:
        cat = 2
        title = "Compact dorm microwave"
    status = "sold" if i <= 120 else ("removed" if i in (398,399) else "active")
    price = round(8 + (i * 13.37) % 492, 2)
    if i == COMPETING_LISTING:
        seller = 3
        title = "Laptop with two pending offers"
        price = 40
    listings.append((i, seller, cat, title, f"Synthetic description for {title}.", f"{price:.2f}", conditions[i%4], status, (NOW-timedelta(days=i%180)).isoformat(" "), (NOW-timedelta(days=i%30)).isoformat(" ")))
# Listing 400 is deliberately dependency-free and deletable by demo seller user 3.
listings[-1] = (400, 3, 8, "Deletable empty listing", "Fixture for physical deletion.", "12.00", "good", "active", NOW.isoformat(" "), NOW.isoformat(" "))
write("listings.csv", ["ListingID","SellerID","CategoryID","Title","Description","Price","ItemCondition","Status","CreatedAt","UpdatedAt"], listings)

conversations = []
for i in range(1, 251):
    listing = COMPETING_LISTING if i in COMPETING_OFFERS else i
    seller = listings[listing-1][1]
    buyer = 3 + ((i * 11) % 145)
    if buyer == seller: buyer = 3 + ((buyer-2) % 145)
    if i in COMPETING_OFFERS:
        buyer = COMPETING_OFFERS[i][0]
    conversations.append((i, listing, buyer, (NOW-timedelta(days=listing%90)).isoformat(" ")))
write("conversations.csv", ["ConversationID","ListingID","BuyerID","CreatedAt"], conversations)

messages = []
mid = 1
for conv, listing, buyer, created in conversations:
    seller = listings[listing-1][1]
    count = 3 if conv <= 100 else 2
    for j in range(count):
        sender = buyer if j % 2 == 0 else seller
        offer = ""
        offer_status = ""
        if j == 0 and conv <= 180:
            offer = f"{max(1, float(listings[listing-1][5]) * .9):.2f}"
            offer_status = "accepted" if listing <= 120 else "pending"
        elif j == 0 and conv in COMPETING_OFFERS:
            offer = COMPETING_OFFERS[conv][1]
            offer_status = "pending"
        messages.append((mid, conv, sender, f"Synthetic message {j+1} in conversation {conv}.", offer, offer_status, (datetime.fromisoformat(created)+timedelta(hours=j)).isoformat(" ")))
        mid += 1
while len(messages) < 600:
    conv = ((len(messages)-1) % 250) + 1
    listing = conversations[conv-1][1]
    sender = conversations[conv-1][2]
    messages.append((mid, conv, sender, "Additional synthetic follow-up.", "", "", NOW.isoformat(" "))); mid += 1
write("messages.csv", ["MessageID","ConversationID","SenderID","Body","OfferAmount","OfferStatus","SentAt"], messages)

accepted_offers = {message[1]: message for message in messages if message[5] == "accepted"}
transactions = []
for transaction_id, (conversation_id, listing_id, buyer_id, _) in enumerate(conversations[:120], 1):
    offer = accepted_offers[conversation_id]
    seller_id = listings[listing_id - 1][1]
    completed_at = datetime.fromisoformat(offer[6]) + timedelta(hours=1)
    transactions.append((transaction_id, listing_id, conversation_id, buyer_id, seller_id, offer[4], completed_at.isoformat(" ")))
write("transactions.csv", ["TransactionID","ListingID","ConversationID","BuyerID","SellerID","SalePrice","CompletedAt"], transactions)

reports = []
for i in range(1, 26):
    reporter = 3 + i
    target_listing = 200+i if i % 2 else ""
    target_user = "" if i % 2 else 100+i
    status = "open" if i <= 10 else ("dismissed" if i <= 17 else "resolved")
    admin = "" if status == "open" else (1 if i % 2 else 2)
    action = "" if status == "open" else ("none" if status == "dismissed" else ("listing_removed" if target_listing else "user_suspended"))
    resolved = "" if status == "open" else NOW.isoformat(" ")
    reports.append((i, reporter, target_listing, target_user, "Synthetic moderation reason", status, admin, action, (NOW-timedelta(days=i)).isoformat(" "), resolved))
write("reports.csv", ["ReportID","ReporterID","TargetListingID","TargetUserID","Reason","Status","ResolvedBy","ResolutionAction","CreatedAt","ResolvedAt"], reports)
print("Generated 150 users, 8 categories, 400 listings, 250 conversations, 600 messages, 120 transactions, and 25 reports.")
