<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shop Center</title>

<style>
:root {
    --bg: #0f172a;
    --card: #111827;
    --primary: #2563eb;
    --green: #16a34a;
    --orange: #ea580c;
    --text: #e5e7eb;
    --muted: #9ca3af;
}

* {
    box-sizing: border-box;
    font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

body {
    margin: 0;
    background: linear-gradient(135deg, #020617, #0f172a);
    color: var(--text);
}

/* Container */
.wrapper {
    max-width: 1200px;
    margin: auto;
    padding: 24px;
}

/* Header */
.header {
    text-align: center;
    margin-bottom: 32px;
    position: relative;
}

.header h1 {
    font-size: 28px;
    margin: 0 0 8px;
}

.header p {
    color: var(--muted);
    font-size: 15px;
}

/* Back Button */
.back-button {
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: var(--text);
    border-radius: 10px;
    padding: 10px 18px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.back-button:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-50%) translateX(-4px);
}

.back-button:active {
    transform: translateY(-50%) scale(0.98);
}

/* Grid */
.shop-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
}

/* Card */
.shop-card {
    background: linear-gradient(180deg, #111827, #020617);
    border-radius: 16px;
    padding: 22px;
    border: 1px solid rgba(255,255,255,0.06);
    transition: transform .25s ease, box-shadow .25s ease;
    cursor: pointer;
}

.shop-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 18px 40px rgba(0,0,0,0.5);
}

/* Card icon */
.icon {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    margin-bottom: 14px;
}

.icon.welfare { background: rgba(22,163,74,.15); color: var(--green); }
.icon.market  { background: rgba(234,88,12,.15); color: var(--orange); }
.icon.store   { background: rgba(37,99,235,.15); color: var(--primary); }

/* Card text */
.shop-card h2 {
    margin: 0 0 8px;
    font-size: 20px;
}

.shop-card p {
    margin: 0 0 18px;
    font-size: 14px;
    color: var(--muted);
    line-height: 1.6;
}

/* Button */
.shop-card a {
    display: inline-block;
    text-decoration: none;
    padding: 10px 18px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    color: #fff;
}

.btn-green { background: var(--green); }
.btn-orange { background: var(--orange); }
.btn-blue { background: var(--primary); }

/* Desktop */
@media (min-width: 768px) {
    .header h1 {
        font-size: 34px;
    }

    .shop-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

/* Mobile adjustments for back button */
@media (max-width: 767px) {
    .header {
        padding-top: 50px;
    }
    
    .back-button {
        top: 0;
        transform: none;
        position: absolute;
        left: 0;
        right: auto;
    }
}
</style>
</head>

<body>

<div class="wrapper">

    <div class="header">
        <a href="../dashboard.php" class="back-button">
            <span>←</span> Back
        </a>
        <h1>Shop Center</h1>
        <p>Select a shop to continue</p>
    </div>

    <div class="shop-grid">

        <!-- Welfare Shop -->
        <div class="shop-card" onclick="location.href='shop/welfare.php'">
            <div class="icon welfare">❤</div>
            <h2>Welfare Shop</h2>
            <p>
                Support community welfare programs, donate funds,
                and help people in need through verified welfare activities.
            </p>
            <a class="btn-green" href="shop/welfare.php">Go to Welfare</a>
        </div>

        <!-- Marketplace -->
        <div class="shop-card" onclick="location.href='shop/marketplace/index.php'">
            <div class="icon market">🛒</div>
            <h2>Marketplace</h2>
            <p>
               COMING SOON 
            </p>
            <a class="btn-orange" href="shop/marketplace/index.php">Open Marketplace</a>
        </div>

        <!-- MAC Shop -->
        <div class="shop-card" onclick="location.href='shop/mac-shop/index.php'">
            <div class="icon store">🏪</div>
            <h2>MAC Official Shop</h2>
            <p>
                COMING SOON
            </p>
            <a class="btn-blue" href="shop/mac-shop/index.php">Visit MAC Shop</a>
        </div>

    </div>

</div>

<script>
// Optional: Add smooth transition effect when going back
document.querySelector('.back-button').addEventListener('click', function(e) {
    e.preventDefault();
    
    // Add fade-out effect
    document.body.style.opacity = '0.7';
    document.body.style.transition = 'opacity 0.2s ease';
    
    // Navigate after brief delay
    setTimeout(() => {
        window.location.href = this.href;
    }, 150);
});

// Reset opacity on page load
window.addEventListener('load', function() {
    document.body.style.opacity = '1';
});
</script>

</body>
</html>