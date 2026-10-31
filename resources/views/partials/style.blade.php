<style>
  :root{--maroon:#800000;--gold:#D4AF37;--warm:#F8F6F2;--ink:#2b2323;--mute:#7a7068;--line:#e3dccf;--tint:rgba(212,175,55,.16)}
  *{box-sizing:border-box}
  body{margin:0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:var(--ink);background:var(--warm)}
  a{color:var(--maroon);text-decoration:none} a:hover{text-decoration:underline}
  .bar{background:var(--maroon);color:var(--warm);padding:12px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;border-bottom:3px solid var(--gold);font-weight:700;letter-spacing:.4px;flex-wrap:wrap}
  .bar a,.bar button{color:var(--warm);background:none;border:0;font:inherit;cursor:pointer;font-weight:400}
  .bar nav{display:flex;gap:18px;align-items:center;font-size:13px;flex-shrink:0} .bar nav form{margin:0} .bar small{font-weight:400}
  .bar nav a,.bar nav button{white-space:nowrap;padding:8px 4px}
  .chip{background:#fff;padding:4px 12px;display:inline-flex;align-items:center;border-bottom:3px solid var(--gold)} .chip img{height:42px;width:auto;display:block}
  .brandwrap{display:flex;align-items:center;gap:14px;min-width:0;flex:1 1 auto}
  .brandwrap span{min-width:0;line-height:1.25}
  .page{min-height:100vh;display:flex;flex-direction:column} .page>.body{flex:1}
  .foot{background:var(--maroon);color:var(--gold);text-align:center;padding:14px;font-size:13px;border-top:3px solid var(--gold)} .foot a{color:var(--gold)}
  .app{display:flex;min-height:100vh}
  .sb{width:225px;flex:none;background:var(--maroon);color:var(--warm)}
  .sb .logo{background:#fff;padding:12px 14px;border-bottom:3px solid var(--gold)} .sb .logo img{width:100%;height:auto;display:block}
  .sb a{display:block;padding:11px 18px;color:rgba(248,246,242,.82);border-left:4px solid transparent} .sb a:hover{text-decoration:none;background:rgba(0,0,0,.15)}
  .sb a.on{background:rgba(0,0,0,.28);color:#fff;font-weight:700;border-left-color:var(--gold)}
  .main{flex:1;min-width:0} .content{padding:22px 26px}
  .wrap{max-width:1000px;margin:0 auto;padding:24px}
  .card{background:#fff;border:1px solid var(--line);padding:20px;margin-bottom:18px}
  .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:22px}
  .stat{background:#fff;border:1px solid var(--line);border-top:3px solid var(--gold);padding:16px} .stat b{display:block;font-size:30px;color:var(--maroon)} .stat span{color:var(--mute);font-size:13px}
  h2{margin:0 0 14px;color:var(--maroon)} h3{margin:0 0 8px}
  table{border-collapse:collapse;width:100%;background:#fff;border:1px solid var(--line)} th,td{text-align:left;padding:10px 12px;border-bottom:1px solid var(--line)} th{background:var(--tint);font-size:13px;color:var(--maroon)}
  label{display:block;font-weight:700;margin:14px 0 5px;font-size:12px;color:var(--maroon)}
  input[type=text],input[type=email],input[type=password],select,textarea,input[type=file]{width:100%;padding:9px 10px;border:1px solid var(--line);background:#fff;font:inherit;color:var(--ink)}
  input:focus,select:focus,textarea:focus{outline:2px solid var(--gold);border-color:var(--gold)}
  textarea{min-height:110px} .row{display:flex;gap:14px} .row>div{flex:1}
  .btn{display:inline-block;background:var(--maroon);color:var(--warm);border:2px solid var(--maroon);padding:8px 18px;font:inherit;font-weight:700;font-size:12px;letter-spacing:.5px;text-transform:uppercase;cursor:pointer}
  .btn:hover{background:var(--gold);border-color:var(--gold);color:var(--maroon);text-decoration:none}
  .btn.gold{background:var(--gold);border-color:var(--gold);color:var(--maroon)} .btn.gold:hover{background:var(--maroon);color:var(--warm);border-color:var(--maroon)}
  .btn.line{background:#fff;color:var(--maroon)} .btn.w{display:block;width:100%;margin-bottom:10px;text-align:center}
  .badge{display:inline-block;padding:2px 10px;font-size:12px;background:var(--tint);color:var(--maroon);border:1px solid var(--gold)}
  .badge.published,.badge.approved{background:var(--maroon);color:var(--warm);border-color:var(--maroon)} .badge.declined{background:#fff;color:var(--mute);border-color:var(--line)}
  .err{color:var(--maroon);font-size:13px;margin-top:4px;font-weight:700} .ok{background:var(--tint);border-left:4px solid var(--gold);padding:10px 14px;margin-bottom:16px}
  .mute{color:var(--mute)}
  .split{display:flex;gap:48px;align-items:center;padding:50px 24px;max-width:1000px;margin:0 auto} .split>div{flex:1}
  .split h1{font-size:30px;margin:18px 0 6px;color:var(--maroon)} .split img.big{width:100%;max-width:440px;height:auto;display:block}
  .signin{border:1px solid var(--line);border-top:4px solid var(--maroon);background:#fff;padding:22px}
  .searchrow{display:flex;gap:10px;margin-bottom:12px} .searchrow input{flex:1}
  .filters{display:flex;gap:12px;margin-bottom:20px} .filters select{width:auto;min-width:160px}
  .hit{display:flex;gap:16px;align-items:center;justify-content:space-between;background:#fff;border:1px solid var(--line);border-left:4px solid var(--gold);padding:14px 18px;margin-bottom:12px}
  .hit h3 a{color:var(--maroon)} .hit p{margin:0 0 4px;color:var(--mute);line-height:1.5}
  .steps{display:flex;margin:18px 0 8px} .step{flex:1;text-align:center;position:relative;font-size:12px;color:var(--mute)}
  .step i{display:block;width:16px;height:16px;border-radius:50%;background:var(--line);margin:0 auto 6px;position:relative;z-index:1}
  .step:not(:first-child)::before{content:"";position:absolute;top:6px;left:-50%;width:100%;height:4px;background:var(--line)}
  .step.done i,.step.done::before{background:var(--maroon)} .step.done{color:var(--ink)}
  .tags span{display:inline-block;border:1px solid var(--line);background:#fff;padding:3px 12px;margin-right:6px;font-size:12px}
  .bar img{
  filter: drop-shadow(0 0 1px #fff) drop-shadow(0 0 7px #fff) drop-shadow(0 0 6px rgba(255,255,255,.75));
}header.bar .brandwrap a:has(img){
  background:#fff;
  padding:6px 18px;
  border-radius:8px;
  box-shadow:0 2px 8px rgba(0,0,0,.25);
  display:inline-flex;
  align-items:center;
}
header.bar .brandwrap img{ height:44px; width:auto; display:block; }
  @media(max-width:800px){
    .app,.split,.row{flex-direction:column;gap:12px}.sb{width:auto}.filters{flex-direction:column}
    .sb .logo{display:flex;justify-content:center;align-items:center;text-align:center}
    .sb .logo img{width:auto;max-width:min(240px,72vw);height:auto;margin:0 auto;display:block}
    .bar{padding:10px 12px;gap:10px;flex-direction:column;align-items:stretch}
    .bar>span{display:block;width:100%;text-align:center;white-space:normal;overflow:visible;word-break:break-word}
    .brandwrap{width:100%;flex-direction:column;align-items:center;justify-content:center;gap:8px;text-align:center}
    .brandwrap span{display:block;font-size:12px;letter-spacing:.3px;white-space:normal;overflow:visible;word-break:break-word;max-width:100%}
    header.bar .brandwrap img,.chip img{height:40px}
    header.bar .brandwrap a:has(img){padding:6px 14px;margin:0 auto}
    .bar nav{width:100%;justify-content:center;flex-wrap:wrap;gap:6px;font-size:13px}
    .bar nav small{width:100%;text-align:center;white-space:normal;overflow:visible;word-break:break-word}
    .bar nav a,.bar nav button{
      flex:1;display:inline-flex;align-items:center;justify-content:center;
      min-height:44px;padding:10px 8px;text-align:center;
      background:rgba(0,0,0,.18);border-radius:6px
    }
    .bar nav a:hover,.bar nav button:hover{text-decoration:none;background:rgba(0,0,0,.3)}
  }
</style>
