<?php
declare(strict_types=1);require __DIR__.'/lib.php';$page=$_GET['page']??'browse';$error='';
try{if($_SERVER['REQUEST_METHOD']==='POST'){post();$a=$_POST['action']??'';$u=user();
if($a==='switch'){$_SESSION['user']=(int)$_POST['user'];go('index.php');}guard($u);
if($a==='listing'){$id=(int)($_POST['id']??0);$v=[(int)$_POST['category'],trim($_POST['title']),trim($_POST['description']),(float)$_POST['price'],$_POST['condition']];if($v[1]===''||$v[2]===''||$v[3]<0)throw new RuntimeException('Invalid listing.');if($id){$q=db()->prepare("UPDATE Listing SET CategoryID=?,Title=?,Description=?,Price=?,ItemCondition=? WHERE ListingID=? AND SellerID=? AND Status='active'");$q->execute([...$v,$id,$u['UserID']]);}else{db()->prepare('INSERT INTO Listing(CategoryID,Title,Description,Price,ItemCondition,SellerID) VALUES(?,?,?,?,?,?)')->execute([...$v,$u['UserID']]);}$_SESSION['notice']=$id?'Listing saved.':'Listing published.';go('?page=seller');}
if($a==='remove'){$id=(int)$_POST['id'];$p=db();$p->beginTransaction();$q=$p->prepare("DELETE FROM Listing WHERE ListingID=? AND SellerID=? AND Status<>'sold' AND NOT EXISTS(SELECT 1 FROM Conversation WHERE ListingID=?) AND NOT EXISTS(SELECT 1 FROM Report WHERE TargetListingID=?)");if(($_POST['mode']??'')==='hide'){
    $q=$p->prepare("UPDATE Listing SET Status='removed' WHERE ListingID=? AND SellerID=? AND Status NOT IN ('sold','removed')");
    $q->execute([$id,$u['UserID']]);
    $notice='Listing removed from browse.';
}else{
    $q->execute([$id,$u['UserID'],$id,$id]);
    $notice='Listing permanently deleted.';
}
if(!$q->rowCount())throw new RuntimeException('Listing unavailable for that action. Refresh My listings and try again.');$p->commit();$_SESSION['notice']=$notice;go('?page=seller');}
if($a==='message'){$lid=(int)$_POST['listing'];$cid=(int)($_POST['conversation']??0);$body=trim($_POST['body']);$offer=$_POST['offer']===''?null:(float)$_POST['offer'];if($body===''||($offer!==null&&$offer<=0))throw new RuntimeException('Invalid message or offer.');$p=db();$p->beginTransaction();$l=$p->prepare('SELECT SellerID,Status FROM Listing WHERE ListingID=? FOR UPDATE');$l->execute([$lid]);$lr=$l->fetch();if(!$lr||$lr['Status']!=='active')throw new RuntimeException('Unavailable listing.');if(!$cid){if((int)$lr['SellerID']===(int)$u['UserID'])throw new RuntimeException('Seller cannot buy own listing.');$p->prepare('INSERT INTO Conversation(ListingID,BuyerID) VALUES(?,?)')->execute([$lid,$u['UserID']]);$cid=(int)$p->lastInsertId();}$m=$p->prepare('SELECT 1 FROM Conversation c JOIN Listing l USING(ListingID) WHERE ConversationID=? AND (BuyerID=? OR SellerID=?)');$m->execute([$cid,$u['UserID'],$u['UserID']]);if(!$m->fetchColumn())throw new RuntimeException('Thread denied.');$p->prepare('INSERT INTO Message(ConversationID,SenderID,Body,OfferAmount,OfferStatus) VALUES(?,?,?,?,?)')->execute([$cid,$u['UserID'],$body,$offer,$offer===null?null:'pending']);$p->commit();$_SESSION['notice']='Message sent.';go('?page=thread&id='.$cid);}
if($a==='offer'){$mid=(int)$_POST['mid'];$status=$_POST['status'];if($status==='accepted'){$p=db();$p->beginTransaction();$q=$p->prepare('SELECT m.OfferAmount,m.OfferStatus,c.ConversationID,c.BuyerID,c.ListingID,l.SellerID FROM Message m JOIN Conversation c USING(ConversationID) JOIN Listing l USING(ListingID) WHERE MessageID=?');$q->execute([$mid]);$o=$q->fetch();if(!$o||$o['OfferStatus']!=='pending'||(int)$o['SellerID']!==(int)$u['UserID'])throw new RuntimeException('Offer denied.');$lock=$p->prepare('SELECT Status FROM Listing WHERE ListingID=? FOR UPDATE');$lock->execute([$o['ListingID']]);if($lock->fetchColumn()!=='active')throw new RuntimeException('Already sold.');$p->prepare('INSERT INTO `Transaction`(ListingID,ConversationID,BuyerID,SellerID,SalePrice) VALUES(?,?,?,?,?)')->execute([$o['ListingID'],$o['ConversationID'],$o['BuyerID'],$u['UserID'],$o['OfferAmount']]);$p->prepare("UPDATE Listing SET Status='sold' WHERE ListingID=?")->execute([$o['ListingID']]);$p->prepare("UPDATE Message m JOIN Conversation c USING(ConversationID) SET OfferStatus=IF(MessageID=?,'accepted','rejected') WHERE ListingID=? AND OfferStatus='pending'")->execute([$mid,$o['ListingID']]);$p->commit();}go('?page=history');}
if($a==='report'){$type=$_POST['type'];$lid=$type==='listing'?(int)$_POST['target']:null;$uid=$type==='user'?(int)$_POST['target']:null;db()->prepare('INSERT INTO Report(ReporterID,TargetListingID,TargetUserID,Reason) VALUES(?,?,?,?)')->execute([$u['UserID'],$lid,$uid,trim($_POST['reason'])]);go('?page=history');}
if($a==='moderate'){guard($u,true);$p=db();$p->beginTransaction();$q=$p->prepare("SELECT * FROM Report WHERE ReportID=? AND Status='open' FOR UPDATE");$q->execute([$_POST['rid']]);$r=$q->fetch();if(!$r)throw new RuntimeException('Report unavailable.');$d=$_POST['decision'];if(str_starts_with($d,'listing_'))$p->prepare('UPDATE Listing SET Status=? WHERE ListingID=?')->execute([$d==='listing_removed'?'removed':'flagged',$r['TargetListingID']]);if(str_starts_with($d,'user_'))$p->prepare('UPDATE `User` SET Status=? WHERE UserID=?')->execute([$d==='user_suspended'?'suspended':'active',$r['TargetUserID']]);$p->prepare('UPDATE Report SET Status=?,ResolvedBy=?,ResolutionAction=?,ResolvedAt=NOW() WHERE ReportID=?')->execute([$d==='none'?'dismissed':'resolved',$u['UserID'],$d,$r['ReportID']]);$p->commit();$_SESSION['notice']='Moderation decision saved.';go('?page=admin');}}
}catch(Throwable $e){if(isset($p)&&$p instanceof PDO&&$p->inTransaction())$p->rollBack();$error=$e->getMessage();}
try{$u=user();}catch(Throwable $e){$u=['UserID'=>0,'DisplayName'=>'Database unavailable','Role'=>'student','Status'=>'active'];$error=$e->getMessage();}
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Campus Marketplace</title>
  <link rel="stylesheet" href="assets/style.css">
  <link rel="stylesheet" href="assets/refinements.css">
  <link rel="stylesheet" href="assets/marketplace.css?v=category-chips">
</head>
<body>
<a class="skip-link" href="#content">Skip to content</a>
<header class="site-header">
  <div class="site-header-inner">
    <a class="site-brand" href="?page=browse">
      <span class="brand-mark" aria-hidden="true">CM</span>
      Campus Marketplace
    </a>
    <nav aria-label="Main navigation">
      <a href="?page=browse" <?=$page === 'browse' ? 'aria-current="page"' : ''?>>Browse</a>
      <a href="?page=seller" <?=$page === 'seller' ? 'aria-current="page"' : ''?>>My listings</a>
      <a href="?page=history" <?=$page === 'history' ? 'aria-current="page"' : ''?>>History</a>
      <?php if ($u['Role'] === 'admin' && $u['Status'] === 'active'): ?>
        <a href="?page=relations" <?=$page === 'relations' ? 'aria-current="page"' : ''?>>Database tables</a>
        <a href="?page=admin" <?=$page === 'admin' ? 'aria-current="page"' : ''?>>Admin</a>
      <?php endif ?>
    </nav>
  </div>
</header>
<main id="content">
  <details class="bar demo-account">
    <summary>Demo account <span><?=h($u['DisplayName'])?> · <?=h(ucfirst($u['Role']))?></span></summary>
    <form method="post">
      <input type="hidden" name="csrf" value="<?=csrf()?>">
      <input type="hidden" name="action" value="switch">
      <label>Choose a demo account
        <select name="user">
          <?php foreach ([10 => 'Buyer 10', 11 => 'Buyer 11', 3 => 'Seller 3', 1 => 'Admin 1'] as $id => $label): ?>
            <option value="<?=$id?>" <?=((int)$u['UserID'] === $id ? 'selected' : '')?>><?=h($label)?></option>
          <?php endforeach ?>
        </select>
      </label>
      <button>Switch account</button>
    </form>
  </details>
  <?php if ($error): ?><p class="notice" role="alert"><?=h($error)?></p><?php endif ?>
<?php if(isset($_SESSION['notice'])):?><p class="success" role="status"><?=h($_SESSION['notice'])?></p><?php unset($_SESSION['notice']); endif?>
<?php if ($page === 'browse'):
    $keyword = trim((string)($_GET['q'] ?? ''));
    $minimum = (string)($_GET['min'] ?? '');
    $maximum = (string)($_GET['max'] ?? '');
    $selectedCategory = (int)($_GET['cat'] ?? 0);
    $conditions = ['' => 'Any condition', 'new' => 'New', 'like_new' => 'Like new', 'good' => 'Good', 'fair' => 'Fair'];
    $condition = (string)($_GET['condition'] ?? '');
    if (!isset($conditions[$condition])) {
        $condition = '';
    }
    $sortOptions = ['recent' => 'Newest first', 'price_low' => 'Price: low to high', 'price_high' => 'Price: high to low'];
    $sort = (string)($_GET['sort'] ?? 'recent');
    if (!isset($sortOptions[$sort])) {
        $sort = 'recent';
    }
    $ordering = [
        'recent' => 'l.CreatedAt DESC',
        'price_low' => 'l.Price ASC, l.CreatedAt DESC',
        'price_high' => 'l.Price DESC, l.CreatedAt DESC',
    ][$sort];
    $categoryRows = db()->query('SELECT CategoryID, CategoryName, Description FROM Category ORDER BY CategoryName')
        ->fetchAll();
    $categories = array_column($categoryRows, 'CategoryName', 'CategoryID');
    if ($selectedCategory !== 0 && !isset($categories[$selectedCategory])) {
        $selectedCategory = 0;
    }

    $search = db()->prepare(
        "SELECT l.ListingID, c.CategoryID, l.Title, l.Price, l.ItemCondition, u.DisplayName AS Seller
         FROM Listing l
         JOIN Category c ON c.CategoryID = l.CategoryID
         JOIN `User` u ON u.UserID = l.SellerID
         WHERE l.Status = 'active' AND (l.Title LIKE ? OR l.Description LIKE ?) AND l.Price BETWEEN ? AND ?
           AND (? = '' OR l.ItemCondition = ?)
         ORDER BY $ordering, l.ListingID DESC"
    );
    $searchTerm = '%' . $keyword . '%';
    $search->execute([$searchTerm, $searchTerm, (float)$minimum, $maximum === '' ? 99999999.99 : (float)$maximum, $condition, $condition]);
    $listingsByCategory = [];
    foreach ($search as $listing) {
        $listingsByCategory[$listing['CategoryID']][] = $listing;
    }

    $categoryLinks = [];
    foreach ([0 => 'All categories'] + $categories as $categoryId => $categoryName) {
        $categoryLinks[$categoryId] = '?' . http_build_query([
            'page' => 'browse', 'cat' => $categoryId, 'q' => $keyword, 'min' => $minimum, 'max' => $maximum,
            'condition' => $condition, 'sort' => $sort,
        ]) . '#browse-listings';
    }
    $visibleCategories = $selectedCategory === 0 ? $categories : [$selectedCategory => $categories[$selectedCategory]];
    $totalMatches = array_sum(array_map('count', $listingsByCategory));
    $visibleMatches = $selectedCategory === 0 ? $totalMatches : count($listingsByCategory[$selectedCategory] ?? []);
    $browseOverview = $selectedCategory === 0 && $keyword === '' && $minimum === '' && $maximum === '' && $condition === '' && $sort === 'recent';
?>
<?php if ($browseOverview): ?>
  <section class="market-hero" aria-labelledby="market-heading">
    <div class="market-hero-copy">
      <h1 id="market-heading">Good finds.<br>Close to campus.</h1>
      <p>Pick up textbooks, dorm essentials, and everyday gear from fellow students. Pass along what you no longer need.</p>
      <div class="hero-actions">
        <a class="button" href="#browse-listings">Browse listings</a>
        <a class="button button-outline" href="?page=seller">Post a listing</a>
      </div>
    </div>
    <img src="assets/marketplace_logo.png" alt="University of Rochester Campus Marketplace" width="1254" height="1254">
  </section>
  <section class="category-directory" aria-labelledby="category-directory-heading">
    <h2 id="category-directory-heading">Shop by category</h2>
    <ul>
      <?php foreach ($categoryRows as $category):
          $categoryId = $category['CategoryID'];
          $available = count($listingsByCategory[$categoryId] ?? []);
      ?>
        <li><a href="<?=h($categoryLinks[$categoryId])?>">
          <strong><?=h($category['CategoryName'])?></strong>
          <span><?=h($category['Description'])?></span>
          <small><?=$available?> <?=$available === 1 ? 'listing' : 'listings'?></small>
        </a></li>
      <?php endforeach ?>
    </ul>
  </section>
<?php endif ?>
<section id="browse-listings" class="browse-listings" aria-labelledby="browse-heading">
<?php if ($browseOverview): ?>
  <h2 id="browse-heading">Browse listings</h2>
<?php else: ?>
  <h1 id="browse-heading"><?=h($categories[$selectedCategory] ?? 'Browse listings')?></h1>
<?php endif ?>
<form class="filters">
  <input type="hidden" name="page" value="browse">
  <label class="keyword-field">Search listings<input type="search" name="q" placeholder="Try microwave, textbook, or bicycle" value="<?=h($keyword)?>"></label>
  <label>Category<select name="cat"><option value="0">All categories</option>
    <?php foreach ($categories as $categoryId => $categoryName): ?>
      <option value="<?=$categoryId?>" <?=$selectedCategory === $categoryId ? 'selected' : ''?>><?=h($categoryName)?></option>
    <?php endforeach ?>
  </select></label>
  <label>Condition<select name="condition">
    <?php foreach ($conditions as $value => $label): ?>
      <option value="<?=h($value)?>" <?=$condition === $value ? 'selected' : ''?>><?=h($label)?></option>
    <?php endforeach ?>
  </select></label>
  <label>Min price ($)<input name="min" type="number" min="0" step=".01" value="<?=h($minimum)?>"></label>
  <label>Max price ($)<input name="max" type="number" min="0" step=".01" value="<?=h($maximum)?>"></label>
  <label>Sort by<select name="sort">
    <?php foreach ($sortOptions as $value => $label): ?>
      <option value="<?=h($value)?>" <?=$sort === $value ? 'selected' : ''?>><?=h($label)?></option>
    <?php endforeach ?>
  </select></label>
  <div class="filter-actions">
    <button>Search</button>
    <a href="?page=browse#browse-listings">Clear filters</a>
  </div>
</form>
<nav class="category-nav" aria-label="Listing categories">
  <?php foreach ([0 => 'All categories'] + $categories as $categoryId => $categoryName): ?>
    <a href="<?=h($categoryLinks[$categoryId])?>" <?=$selectedCategory === $categoryId ? 'aria-current="page"' : ''?>>
      <?=h($categoryName)?>
      <span class="category-count"><?=$categoryId === 0 ? $totalMatches : count($listingsByCategory[$categoryId] ?? [])?></span>
    </a>
  <?php endforeach ?>
</nav>
<p class="result-count"><?=$visibleMatches?> matching <?=$visibleMatches === 1 ? 'listing' : 'listings'?></p>
<?php if ($visibleMatches === 0): ?>
  <p class="panel">No listings match these filters. Try another category, keyword, condition, or price range.</p>
<?php endif ?>
<?php foreach ($visibleCategories as $categoryId => $categoryName):
    $categoryListings = $listingsByCategory[$categoryId] ?? [];
    if (!$categoryListings) {
        continue;
    }
    $cards = $selectedCategory === 0 ? array_slice($categoryListings, 0, 4) : $categoryListings;
?>
  <section class="category-section" aria-labelledby="category-<?=$categoryId?>">
    <div class="category-heading">
      <h2 id="category-<?=$categoryId?>"><?=h($categoryName)?></h2>
      <?php if (count($cards) < count($categoryListings)): ?>
        <a class="category-view-all" href="<?=h($categoryLinks[$categoryId])?>"
           aria-label="View all <?=count($categoryListings)?> listings in <?=h($categoryName)?>">View all <?=count($categoryListings)?></a>
      <?php endif ?>
    </div>
    <div class="grid">
      <?php foreach ($cards as $listing): $url = '?page=listing&amp;id=' . (int)$listing['ListingID']; ?>
        <article class="card listing-card">
          <h3><a href="<?=$url?>"><?=h($listing['Title'])?></a></h3>
          <p class="price"><?=money($listing['Price'])?></p>
          <p class="listing-condition"><?=h($conditions[$listing['ItemCondition']] ?? $listing['ItemCondition'])?></p>
          <p class="listing-seller">Seller · <?=h($listing['Seller'])?></p>
          <a class="button listing-link" href="<?=$url?>">View listing</a>
        </article>
      <?php endforeach ?>
    </div>
  </section>
<?php endforeach ?>
</section>
<?php elseif($page==='listing'):$s=db()->prepare('SELECT l.*,c.CategoryName,u.DisplayName Seller FROM Listing l JOIN Category c USING(CategoryID) JOIN `User` u ON u.UserID=SellerID WHERE ListingID=?');$s->execute([$_GET['id']]);$r=$s->fetch();?><section class="panel"><h1><?=h($r['Title'])?></h1><p class="price"><?=money($r['Price'])?></p><p><?=h($r['Description'])?></p><p><?=h($r['CategoryName'])?> · seller <?=h($r['Seller'])?></p><h2>Message seller</h2><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="message"><input type="hidden" name="listing" value="<?=$r['ListingID']?>"><label>Message<textarea name="body" required></textarea></label><label>Offer amount (optional)<input name="offer" type="number" min=".01" step=".01"></label><button>Send message</button></form></section>
<?php elseif($page==='seller'):$cats=db()->query('SELECT * FROM Category');$s=db()->prepare('SELECT Listing.*, (EXISTS(SELECT 1 FROM Conversation WHERE ListingID=Listing.ListingID) OR EXISTS(SELECT 1 FROM Report WHERE TargetListingID=Listing.ListingID)) AS HasHistory FROM Listing WHERE SellerID=? ORDER BY CreatedAt DESC');$s->execute([$u['UserID']]);?><h1>My listings</h1>
<section class="panel">
  <h2>Post listing</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?=csrf()?>">
    <input type="hidden" name="action" value="listing">
    <label>Listing title
      <input name="title" placeholder="e.g., Compact dorm microwave" required>
    </label>
    <label>Category
      <select name="category" required>
        <option value="" disabled selected>Choose a category</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?=$c['CategoryID']?>"><?=h($c['CategoryName'])?></option>
        <?php endforeach ?>
      </select>
    </label>
    <label>Price ($)
      <input name="price" type="number" min="0" step=".01" placeholder="e.g., 25.00" required>
    </label>
    <label>Condition
      <select name="condition" required>
        <option value="" disabled selected>Choose a condition</option>
        <option value="new">New</option>
        <option value="like_new">Like new</option>
        <option value="good">Good</option>
        <option value="fair">Fair</option>
      </select>
    </label>
    <label>Description
      <textarea name="description" placeholder="e.g., Works well, with a small scratch. Pickup near the library." required></textarea>
    </label>
    <button>Publish</button>
  </form>
</section>
<div class="grid"><?php foreach($s as$r):?><article class="card"><h2><?=h($r['Title'])?></h2><p><?=h($r['Status'])?> · <?=money($r['Price'])?></p><?php if($r['Status']!=='sold'):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="mode" value="<?=$r['HasHistory']?'hide':'delete'?>"><input type="hidden" name="id" value="<?=$r['ListingID']?>"><button class="danger"><?=$r['HasHistory']?'Remove from browse':'Delete permanently'?></button></form><?php endif?></article><?php endforeach?></div>
<?php elseif($page==='history'):$s=db()->prepare('SELECT c.ConversationID,l.Title FROM Conversation c JOIN Listing l USING(ListingID) WHERE BuyerID=? OR SellerID=?');$s->execute([$u['UserID'],$u['UserID']]);?><h1>Conversation, offer, and sale history</h1><?php foreach($s as$r):?><p><a href="?page=thread&id=<?=$r['ConversationID']?>"><?=h($r['Title'])?> — thread <?=$r['ConversationID']?></a></p><?php endforeach?>
<?php elseif($page==='thread'):$s=db()->prepare('SELECT c.*,l.Title,l.SellerID FROM Conversation c JOIN Listing l USING(ListingID) WHERE ConversationID=? AND (BuyerID=? OR SellerID=?)');$s->execute([$_GET['id'],$u['UserID'],$u['UserID']]);$t=$s->fetch();if(!$t)throw new RuntimeException('Thread denied.');$m=db()->prepare('SELECT m.*,u.DisplayName FROM Message m JOIN `User` u ON u.UserID=SenderID WHERE ConversationID=?');$m->execute([$t['ConversationID']]);?><h1><?=h($t['Title'])?></h1><?php foreach($m as$r):?><article class="panel"><strong><?=h($r['DisplayName'])?></strong><p><?=h($r['Body'])?></p><?php if($r['OfferAmount']):?><p>Offer <?=money($r['OfferAmount'])?> · <?=h($r['OfferStatus'])?></p><?php if($r['OfferStatus']==='pending'&&(int)$t['SellerID']===(int)$u['UserID']):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="offer"><input type="hidden" name="mid" value="<?=$r['MessageID']?>"><button name="status" value="accepted">Accept</button></form><?php endif?><?php endif?></article><?php endforeach?><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="message"><input type="hidden" name="listing" value="<?=$t['ListingID']?>"><input type="hidden" name="conversation" value="<?=$t['ConversationID']?>"><textarea name="body" required></textarea><input name="offer" type="number" min=".01" step=".01"><button>Reply</button></form>
<?php elseif($page==='admin'):guard($u,true);$s=db()->query("SELECT * FROM Report ORDER BY Status='open' DESC");?><h1>Moderation</h1><?php foreach($s as$r):?><article class="panel"><h2>Report <?=$r['ReportID']?> · <?=h($r['Status'])?></h2><p><?=h($r['Reason'])?></p><?php if($r['Status']==='open'):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="moderate"><input type="hidden" name="rid" value="<?=$r['ReportID']?>"><select name="decision"><option value="none">Dismiss</option><?php if($r['TargetListingID']):?><option value="listing_flagged">Flag listing</option><option value="listing_removed">Remove from browse</option><?php else:?><option value="user_suspended">Suspend user</option><option value="user_reinstated">Reinstate user</option><?php endif?></select><button>Save decision</button></form><?php endif?></article><?php endforeach?>
<?php elseif($page==='relations'):guard($u,true);foreach(['User','Category','Listing','Conversation','Message','Transaction','Report']as$table):$rows=db()->query("SELECT * FROM `$table` LIMIT 50")->fetchAll();?><section class="panel table"><h2><?=h($table)?></h2><?php if($rows):?><table><tr><?php foreach(array_keys($rows[0])as$c):?><th><?=h($c)?></th><?php endforeach?></tr><?php foreach($rows as$r):?><tr><?php foreach($r as$v):?><td><?=h($v)?></td><?php endforeach?></tr><?php endforeach?></table><?php endif?></section><?php endforeach;endif?></main></body></html>
