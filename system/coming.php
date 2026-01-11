


<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>MACiNTERNAL — Coming Soon</title>
  <link rel="icon" type="image/png" href="../assets/images/tl.png">
  <meta name="description" content="MACiNTERNAL — We are building something new. Coming soon." />

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">

  <style>
    :root{
      --bg-1:#0b0f17;
      --bg-2:#07080b;
      --accent:#7c5cff;
      --muted:rgba(255,255,255,0.75);
    }
    *{box-sizing:border-box}
    html,body{height:100%;margin:0;font-family:'Inter',system-ui,sans-serif;color:#e6eef8}
    body{
      background: radial-gradient(1000px 600px at 10% 20%, rgba(124,92,255,0.1), transparent),
                  radial-gradient(900px 400px at 90% 80%, rgba(0,200,255,0.05), transparent),
                  linear-gradient(180deg,var(--bg-1),var(--bg-2));
      overflow:hidden;
      display:flex;align-items:center;justify-content:center;
    }

    .float-shape{
      position:absolute; border-radius:50%; opacity:0.12; filter:blur(20px);
      transform:translate3d(0,0,0);
      animation:float 14s ease-in-out infinite;
    }
    .s1{width:480px;height:480px;left:-10%;top:-10%;background:linear-gradient(135deg,#7049ff,#2ac7ff)}
    .s2{width:360px;height:360px;right:-8%;bottom:-12%;background:linear-gradient(120deg,#ff6b88,#7c5cff); animation-duration:18s}
    .s3{width:140px;height:140px;left:50%;top:10%;background:linear-gradient(120deg,#00ffd1,#00b3ff);opacity:0.06;animation-duration:10s}
    @keyframes float{0%{transform:translateY(0) rotate(0deg)}50%{transform:translateY(-40px) rotate(8deg)}100%{transform:translateY(0) rotate(0deg)}}

    .content{
      position:relative;z-index:5;
      text-align:center;
      padding:40px;
      max-width:600px;
      background:linear-gradient(180deg, rgba(255,255,255,0.03), rgba(255,255,255,0.01));
      border-radius:20px;
      backdrop-filter:blur(6px);
      box-shadow:0 10px 30px rgba(2,6,23,0.6);
    }

    .logo{
      font-size:40px;
      font-weight:700;
      background:linear-gradient(90deg,var(--accent),#00c2ff);
      -webkit-background-clip:text;
      background-clip:text;
      -webkit-text-fill-color:transparent;
      margin-bottom:16px;
    }
    h1{font-size:32px;margin:0 0 12px}
    p{font-size:18px;color:var(--muted);margin:0}
  </style>
</head>
<body>


  <div class="float-shape s1"></div>
  <div class="float-shape s2"></div>
  <div class="float-shape s3"></div>

  <div class="content">
    <div class="logo">MACiNTERNAL</div>
    <h1>We are bringing something big</h1>
    <p>A brand new platform for reloads and payments is on the way. <br>
    Stay tuned — we are launching very soon!</p>
  </div>
</body>
</html>