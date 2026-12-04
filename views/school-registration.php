<?php
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$kes = static function ($amount): string {
    $value = (float)$amount;
    return 'KES ' . number_format($value, abs($value - round($value)) < 0.00001 ? 0 : 2);
};
$companyDetails = is_array($companyDetails ?? null) ? $companyDetails : [];
$footerCompanyName = trim((string)($companyDetails['company_name'] ?? 'EBAS SOFTWARES')) ?: 'EBAS SOFTWARES';
$footerCompanyEmail = trim((string)($companyDetails['company_email'] ?? ''));
$footerSupportEmail = trim((string)($companyDetails['support_email'] ?? ''));
$footerEmail = $footerSupportEmail !== '' ? $footerSupportEmail : $footerCompanyEmail;
$footerPhone = trim((string)($companyDetails['support_phone'] ?? ''));
$footerAddress = trim((string)($companyDetails['company_address'] ?? ''));
$footerWebsite = trim((string)($companyDetails['company_website'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $h($title ?? 'Register Your School') ?> — EBAS SOFTWARES</title>
<style>
:root{--g:#087a48;--gd:#075d39;--gl:#e8f5ee;--ink:#20342a;--mut:#718078;--line:#e1eae3;--page:#f4f8f5;--white:#fff}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--page);color:var(--ink);font:15px/1.6 "Segoe UI",Arial,sans-serif}
a{color:var(--g);text-decoration:none}
/* NAV */
.nav{align-items:center;background:var(--white);border-bottom:1px solid var(--line);display:flex;justify-content:space-between;padding:0 40px;position:sticky;top:0;z-index:100;height:64px;box-shadow:0 1px 8px rgba(8,122,72,.06)}
.nav-brand{align-items:center;display:flex;gap:12px}
.nav-logo{height:38px;width:auto}
.nav-name{color:var(--g);font-size:15px;font-weight:800;letter-spacing:.02em}
.nav-name span{color:var(--mut);font-weight:400;font-size:12px;display:block;letter-spacing:.04em;text-transform:uppercase}
.nav-right{align-items:center;display:flex;gap:16px}
.nav-link{color:var(--mut);font-size:13px;font-weight:600}
.nav-link:hover{color:var(--g)}
.nav-btn{background:var(--g);border-radius:8px;color:#fff;font-size:13px;font-weight:700;padding:9px 18px}
.nav-btn:hover{background:var(--gd)}
/* HERO SLIDER */
.hero{color:#fff;padding:64px 40px 72px;text-align:left;position:relative;overflow:hidden;min-height:520px}
.hero-slide{background-position:center center;background-repeat:no-repeat;background-size:cover;inset:0;opacity:0;position:absolute;transition:opacity 1.2s ease-in-out;z-index:0}
.hero-slide.active{opacity:1}
.hero-slide::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(4,58,32,.88) 0%,rgba(8,122,72,.72) 55%,rgba(6,100,60,.60) 100%)}
.hero-slide:nth-child(1){background-image:url('https://images.unsplash.com/photo-1580582932707-520aed937b7b?w=1400&q=80')}
.hero-slide:nth-child(2){background-image:url('https://images.unsplash.com/photo-1509062522246-3755977927d7?w=1400&q=80')}
/* dot indicators */
.hero-dots{bottom:18px;display:flex;gap:7px;left:50%;position:absolute;transform:translateX(-50%);z-index:3}
.hero-dot{background:rgba(255,255,255,.4);border:0;border-radius:999px;cursor:pointer;height:8px;padding:0;transition:background .3s,width .3s;width:8px}
.hero-dot.active{background:#fff;width:24px}
.hero-inner{align-items:center;display:grid;gap:36px;grid-template-columns:minmax(0,1.1fr) minmax(320px,.9fr);margin:0 auto;max-width:1120px;position:relative;z-index:2}
.hero-copy{min-width:0}
.hero-eyebrow{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);border-radius:999px;color:rgba(255,255,255,.9);display:inline-flex;align-items:center;gap:7px;font-size:10px;font-weight:700;letter-spacing:.1em;margin-bottom:18px;padding:6px 12px;text-transform:uppercase}
.hero-eyebrow svg{height:14px;width:14px}
.hero h1{font-size:clamp(32px,5vw,54px);font-weight:800;letter-spacing:-.03em;line-height:1.1;margin-bottom:18px}
.hero h1 span{color:#6ee7b7}
.hero-sub{color:rgba(255,255,255,.8);font-size:clamp(15px,2vw,18px);line-height:1.6;margin:0 0 26px;max-width:600px}
.hero-actions{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.hero-btn{border-radius:10px;font-size:14px;font-weight:700;padding:14px 28px}
.hero-btn-white{background:#fff;color:var(--g)}.hero-btn-white:hover{background:#f0fdf4}
.hero-btn-outline{background:transparent;border:2px solid rgba(255,255,255,.5);color:#fff}.hero-btn-outline:hover{background:rgba(255,255,255,.1)}
.hero-actions{justify-content:flex-start}
.hero-stats{display:flex;gap:0;justify-content:flex-start;margin-top:34px;flex-wrap:wrap;border-top:1px solid rgba(255,255,255,.15);padding-top:22px}
.hero-stat{padding:0 15px;text-align:left;border-right:1px solid rgba(255,255,255,.15)}
.hero-stat:first-child{padding-left:0}
.hero-stat:last-child{border-right:0}
.hero-stat strong{display:block;font-size:21px;font-weight:800;letter-spacing:-.02em}
.hero-stat span{color:rgba(255,255,255,.7);font-size:10px;margin-top:2px;display:block}
.hero-visual{align-items:center;display:flex;justify-content:center;min-height:360px;position:relative}
.hero-visual::before{background:radial-gradient(circle,rgba(255,255,255,.16),rgba(255,255,255,0) 68%);content:"";height:370px;position:absolute;width:370px}
.hero-visual-card{background:linear-gradient(145deg,rgba(255,255,255,.19),rgba(255,255,255,.08));border:1px solid rgba(255,255,255,.3);border-radius:30px;height:310px;max-width:410px;overflow:hidden;position:relative;width:100%;box-shadow:0 24px 60px rgba(0,35,20,.2);backdrop-filter:blur(4px)}
.hero-visual-card::before,.hero-visual-card::after{border:1px solid rgba(255,255,255,.18);border-radius:50%;content:"";height:250px;position:absolute;right:-84px;top:-104px;width:250px}
.hero-visual-card::after{height:150px;right:auto;top:auto;bottom:-84px;left:-42px;width:150px}
.student-portrait{background:#fff;border:6px solid rgba(255,255,255,.95);border-radius:50%;height:138px;overflow:hidden;position:absolute;width:138px;box-shadow:0 14px 30px rgba(0,30,18,.2)}
.student-portrait img{display:block;height:100%;object-fit:cover;width:100%}
.student-portrait-one{left:36px;top:44px}
.student-portrait-two{right:34px;top:26px;height:154px;width:154px}
.student-portrait-three{bottom:38px;left:calc(50% - 68px)}
.hero-visual-caption{align-items:center;background:#fff;border:1px solid rgba(8,122,72,.1);border-radius:12px;bottom:17px;box-shadow:0 10px 24px rgba(0,35,20,.18);color:var(--ink);display:flex;gap:10px;left:50%;padding:10px 14px;position:absolute;transform:translateX(-50%);white-space:nowrap}
.hero-visual-caption-icon{align-items:center;background:var(--gl);border-radius:8px;color:var(--g);display:flex;height:34px;justify-content:center;width:34px}
.hero-visual-caption-icon svg{height:19px;width:19px}
.hero-visual-caption span{color:var(--mut);display:block;font-size:9px}
.hero-visual-caption strong{display:block;font-size:11px}
/* FEATURES */
.section{padding:72px 40px}
.section-center{text-align:center;margin-bottom:48px}
.section-eyebrow{color:var(--g);font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;margin-bottom:10px}
.section-title{font-size:clamp(24px,3vw,36px);font-weight:800;letter-spacing:-.025em;margin-bottom:14px}
.section-sub{color:var(--mut);font-size:16px;line-height:1.6;margin:0 auto;max-width:580px}
.features-grid{display:grid;gap:20px;grid-template-columns:repeat(3,minmax(0,1fr));max-width:1100px;margin:0 auto}
.feat{background:var(--white);border:1px solid var(--line);border-radius:16px;padding:30px 26px;transition:box-shadow .2s,transform .2s;display:flex;flex-direction:column;gap:0}
.feat:hover{box-shadow:0 10px 36px rgba(8,122,72,.11);transform:translateY(-3px)}
.feat-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:16px;gap:10px}
.feat-icon{align-items:center;background:var(--gl);border-radius:12px;color:var(--g);display:inline-flex;flex-shrink:0;height:48px;justify-content:center;width:48px}
.feat-icon svg{height:24px;width:24px}
.feat-tag{background:var(--gl);border-radius:999px;color:var(--g);font-size:10px;font-weight:800;letter-spacing:.06em;padding:4px 10px;text-transform:uppercase;white-space:nowrap}
.feat h3{font-size:16px;font-weight:800;margin-bottom:8px;letter-spacing:-.01em}
.feat p{color:var(--mut);font-size:13px;line-height:1.65;margin-bottom:14px}
.feat-list{list-style:none;margin:0;padding:0;margin-top:auto}
.feat-list li{align-items:flex-start;color:var(--mut);display:flex;font-size:12px;gap:7px;padding:5px 0;border-top:1px solid var(--line)}
.feat-list li:first-child{border-top:0;padding-top:0}
.feat-list li::before{content:'✓';color:var(--g);font-weight:800;flex-shrink:0;margin-top:1px}
/* MODULES */
.modules-bg{background:linear-gradient(180deg,#f4f8f5 0,#fff 100%)}
.modules-grid{display:grid;gap:12px;grid-template-columns:repeat(4,minmax(0,1fr));max-width:1100px;margin:0 auto}
.mod{align-items:center;background:var(--white);border:1px solid var(--line);border-radius:10px;cursor:pointer;display:flex;gap:12px;padding:16px;position:relative;transition:border-color .18s,box-shadow .18s,transform .18s}
.mod:hover{border-color:var(--g);box-shadow:0 6px 24px rgba(8,122,72,.13);transform:translateY(-2px)}
.mod:hover .mod-name{color:var(--g)}
.mod-arrow{color:var(--g);flex-shrink:0;margin-left:auto;opacity:0;transition:opacity .18s}
.mod:hover .mod-arrow{opacity:1}
.mod-arrow svg{height:14px;width:14px}
.mod-dot{background:var(--gl);border-radius:9px;color:var(--g);flex-shrink:0;height:38px;width:38px;display:flex;align-items:center;justify-content:center}
.mod-dot svg{fill:none;height:20px;stroke:currentColor;stroke-linecap:round;stroke-linejoin:round;stroke-width:1.7;width:20px}
.icon-sprite{display:none}
.mod-name{font-size:13px;font-weight:700;transition:color .18s}
.mod-desc{color:var(--mut);font-size:11px;margin-top:2px}
/* MODULE MODAL */
.mod-modal-backdrop{align-items:center;background:rgba(7,24,16,.55);backdrop-filter:blur(3px);display:flex;inset:0;justify-content:center;opacity:0;padding:20px;pointer-events:none;position:fixed;transition:opacity .2s;z-index:500}
.mod-modal-backdrop.open{opacity:1;pointer-events:auto}
.mod-modal{background:#fff;border-radius:20px;box-shadow:0 32px 80px rgba(0,0,0,.22);max-height:90vh;max-width:560px;overflow-y:auto;padding:36px;position:relative;transform:translateY(18px) scale(.97);transition:transform .22s,opacity .22s;width:100%;opacity:0}
.mod-modal-backdrop.open .mod-modal{transform:none;opacity:1}
.mod-modal-header{align-items:flex-start;display:flex;gap:16px;margin-bottom:22px}
.mod-modal-icon{align-items:center;background:var(--gl);border-radius:14px;color:var(--g);display:flex;flex-shrink:0;height:54px;justify-content:center;width:54px}
.mod-modal-icon svg{fill:none;height:26px;stroke:currentColor;stroke-linecap:round;stroke-linejoin:round;stroke-width:1.7;width:26px}
.mod-modal-title{font-size:22px;font-weight:800;letter-spacing:-.02em;margin-bottom:4px}
.mod-modal-subtitle{color:var(--mut);font-size:13px}
.mod-modal-close{align-items:center;background:var(--page);border:0;border-radius:8px;color:var(--mut);cursor:pointer;display:flex;height:34px;justify-content:center;position:absolute;right:16px;top:16px;width:34px}
.mod-modal-close:hover{background:var(--line);color:var(--ink)}
.mod-modal-close svg{height:16px;width:16px}
.mod-modal-desc{color:#3a4f43;font-size:14px;line-height:1.7;margin-bottom:22px}
.mod-modal-features{list-style:none;margin:0 0 24px;padding:0}
.mod-modal-features li{align-items:flex-start;border-bottom:1px solid var(--line);display:flex;font-size:13px;gap:10px;padding:9px 0}
.mod-modal-features li:last-child{border-bottom:0}
.mod-modal-features li::before{background:var(--g);border-radius:50%;content:'';flex-shrink:0;height:7px;margin-top:6px;width:7px}
.mod-modal-cta{background:var(--g);border-radius:10px;color:#fff;display:inline-block;font-size:13px;font-weight:700;padding:12px 22px;text-align:center;width:100%}
.mod-modal-cta:hover{background:var(--gd)}
/* PLANS */
.plans-section{background:var(--white);padding:72px 40px}
.plans-grid{display:grid;gap:20px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));max-width:1000px;margin:0 auto}
.plan-card{border:2px solid var(--line);border-radius:16px;padding:28px 24px;position:relative;transition:border-color .2s,box-shadow .2s}
.plan-card:hover{border-color:var(--g);box-shadow:0 8px 32px rgba(8,122,72,.1)}
.plan-card.featured{border-color:var(--g);box-shadow:0 8px 32px rgba(8,122,72,.12)}
.plan-badge{background:var(--g);border-radius:999px;color:#fff;font-size:10px;font-weight:800;left:50%;padding:4px 12px;position:absolute;top:-14px;transform:translateX(-50%);white-space:nowrap}
.plan-name{font-size:13px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--mut);margin-bottom:8px}
.plan-price{align-items:baseline;display:flex;gap:8px;margin-bottom:2px}
.plan-price strong{font-size:27px;font-weight:800;letter-spacing:-.02em}
.plan-price span,.plan-annual-price{color:var(--mut);font-size:12px}
.plan-annual-price{margin-bottom:4px}
.plan-annual-price strong{color:var(--ink);font-size:15px}
.plan-setup{color:#b42318;font-size:11px;font-weight:700;margin-top:8px}
.plan-preview-setup{color:#b42318;font-weight:700}
.plan-students{background:var(--gl);border-radius:6px;color:var(--g);display:inline-block;font-size:11px;font-weight:700;margin:10px 0 14px;padding:4px 10px}
.plan-features{list-style:none;margin:0;padding:0}
.plan-features li{align-items:flex-start;color:var(--mut);display:flex;font-size:12px;gap:8px;margin-bottom:8px}
.plan-features li::before{content:'✓';color:var(--g);font-weight:800;flex-shrink:0}
/* WHY CHOOSE US */
.why-section{background:var(--white);padding:72px 40px}
.why-grid{display:grid;gap:20px;grid-template-columns:repeat(3,minmax(0,1fr));max-width:1100px;margin:0 auto}
.why-card{background:var(--page);border:1px solid var(--line);border-radius:16px;padding:32px 26px;position:relative;overflow:hidden;transition:box-shadow .2s,transform .2s}
.why-card:hover{box-shadow:0 10px 36px rgba(8,122,72,.12);transform:translateY(-3px)}
.why-card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:var(--g);border-radius:16px 16px 0 0}
.why-num{color:rgba(8,122,72,.12);font-size:64px;font-weight:900;letter-spacing:-.04em;line-height:1;position:absolute;right:20px;top:16px}
.why-icon{align-items:center;background:var(--gl);border-radius:14px;color:var(--g);display:inline-flex;height:52px;justify-content:center;margin-bottom:18px;width:52px}
.why-icon svg{height:26px;width:26px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.why-card h3{font-size:17px;font-weight:800;letter-spacing:-.01em;margin-bottom:10px}
.why-card p{color:var(--mut);font-size:13px;line-height:1.7}
.why-card ul{list-style:none;margin:14px 0 0;padding:0}
.why-card ul li{align-items:flex-start;color:var(--mut);display:flex;font-size:12px;gap:8px;margin-bottom:7px}
.why-card ul li::before{content:'✓';color:var(--g);font-weight:800;flex-shrink:0}
/* PROMO POPUP */
.promo-backdrop{align-items:center;background:rgba(4,20,10,.6);backdrop-filter:blur(4px);display:flex;inset:0;justify-content:center;opacity:0;overflow-y:auto;padding:16px;pointer-events:none;position:fixed;transition:opacity .3s;z-index:600}
.promo-backdrop.open{opacity:1;pointer-events:auto}
.promo-box{background:#fff;border-radius:18px;box-shadow:0 32px 72px rgba(0,0,0,.25);max-height:calc(100vh - 32px);max-width:440px;opacity:0;overflow-y:auto;position:relative;transform:translateY(18px) scale(.97);transition:transform .3s,opacity .3s;width:100%}
.promo-backdrop.open .promo-box{opacity:1;transform:none}
.promo-top{background:linear-gradient(135deg,#064d2e 0%,#087a48 60%,#0aad60 100%);padding:22px 24px 18px;position:relative;text-align:center}
.promo-top-bg{inset:0;opacity:.07;position:absolute;background:url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23fff' fill-opacity='1'%3E%3Cpath d='M20 20.5V18H0v-2h20v-2.5l5 3.5-5 3.5zm0-11V7H0V5h20V2.5L25 6l-5 3.5zM20 31.5V29H0v-2h20v-2.5l5 3.5-5 3.5z'/%3E%3C/g%3E%3C/svg%3E")}
.promo-badge{background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.3);border-radius:999px;color:#fff;display:inline-block;font-size:9px;font-weight:800;letter-spacing:.08em;margin-bottom:8px;padding:4px 10px;position:relative;text-transform:uppercase}
.promo-pct{color:#fff;font-size:clamp(46px,10vw,64px);font-weight:900;letter-spacing:-.04em;line-height:1;position:relative}
.promo-pct span{color:#6ee7b7}
.promo-off{color:rgba(255,255,255,.85);font-size:15px;font-weight:700;letter-spacing:.02em;margin-top:4px;position:relative}
.promo-body{padding:18px 22px 20px}
.promo-body h3{font-size:18px;font-weight:800;letter-spacing:-.02em;margin-bottom:6px}
.promo-body p{color:var(--mut);font-size:13px;line-height:1.55;margin-bottom:12px}
.promo-perks{display:grid;gap:6px;grid-template-columns:1fr 1fr;margin-bottom:14px}
.promo-perk{align-items:center;background:var(--gl);border-radius:8px;color:var(--ink);display:flex;font-size:11px;font-weight:600;gap:6px;padding:7px 9px}
.promo-perk svg{color:var(--g);flex-shrink:0;height:14px;width:14px}
.promo-cta{background:var(--g);border-radius:10px;color:#fff;display:block;font-size:13px;font-weight:800;padding:11px;text-align:center;transition:background .15s}
.promo-cta:hover{background:var(--gd)}
.promo-dismiss{color:var(--mut);display:block;font-size:11px;margin-top:8px;text-align:center;cursor:pointer}
.promo-dismiss:hover{color:var(--ink)}
.promo-close{align-items:center;background:rgba(255,255,255,.15);border:0;border-radius:8px;color:#fff;cursor:pointer;display:flex;height:32px;justify-content:center;position:absolute;right:14px;top:14px;width:32px;z-index:1}
.promo-close:hover{background:rgba(255,255,255,.28)}
.promo-close svg{height:15px;width:15px}
.promo-timer{align-items:center;background:rgba(255,255,255,.1);border-radius:8px;color:rgba(255,255,255,.9);display:inline-flex;font-size:10px;font-weight:700;gap:6px;margin-top:8px;padding:5px 10px;position:relative}
.promo-timer svg{height:13px;width:13px}
/* HOW IT WORKS */
.how-grid{display:grid;gap:24px;grid-template-columns:repeat(4,minmax(0,1fr));max-width:1000px;margin:0 auto}
.how-step{text-align:center}
.how-num{align-items:center;background:var(--g);border-radius:50%;color:#fff;display:inline-flex;font-size:18px;font-weight:800;height:52px;justify-content:center;margin-bottom:16px;width:52px}
.how-step h3{font-size:15px;font-weight:700;margin-bottom:8px}
.how-step p{color:var(--mut);font-size:13px;line-height:1.55}
.how-connector{align-items:center;display:flex;justify-content:center;padding-top:26px}
/* FORM SECTION */
.form-section{background:linear-gradient(135deg,#064d2e 0%,#087a48 100%);padding:72px 40px}
.form-wrap{display:grid;gap:48px;grid-template-columns:1fr 1fr;max-width:1000px;margin:0 auto;align-items:start}
.form-left{color:#fff}
.form-left h2{font-size:clamp(24px,3vw,34px);font-weight:800;letter-spacing:-.025em;margin-bottom:14px}
.form-left p{color:rgba(255,255,255,.8);font-size:14px;line-height:1.65;margin-bottom:20px}
.form-trust{display:flex;flex-direction:column;gap:10px;margin-top:24px}
.form-trust-item{align-items:center;display:flex;gap:10px;color:rgba(255,255,255,.85);font-size:13px}
.form-trust-icon{background:rgba(255,255,255,.15);border-radius:8px;color:#6ee7b7;flex-shrink:0;height:34px;width:34px;display:flex;align-items:center;justify-content:center}
.form-trust-icon svg{height:17px;width:17px}
.form-card{background:#fff;border-radius:16px;box-shadow:0 24px 64px rgba(0,0,0,.2);padding:32px}
.form-grid{display:grid;gap:16px 18px;grid-template-columns:repeat(2,minmax(0,1fr))}
.form-section-title{border-bottom:1px solid var(--line);color:var(--g);font-size:11px;font-weight:800;grid-column:1/-1;letter-spacing:.08em;padding-bottom:8px;text-transform:uppercase;margin-top:4px}
label{color:#41574a;display:grid;font-size:13px;font-weight:700;gap:6px}
input,select{background:#fff;border:1px solid #d5e1d9;border-radius:8px;color:var(--ink);font:inherit;min-height:44px;padding:10px 12px;width:100%}
input:focus,select:focus{border-color:var(--g);box-shadow:0 0 0 3px #d8f0e2;outline:0}
.plan-preview{background:#f5faf6;border:1px solid var(--line);border-radius:8px;color:var(--mut);font-size:12px;grid-column:1/-1;line-height:1.7;padding:11px 13px}
.form-note{color:var(--mut);font-size:11px;grid-column:1/-1;line-height:1.55}
.submit-btn{background:var(--g);border:0;border-radius:10px;color:#fff;cursor:pointer;font:700 15px "Segoe UI",Arial,sans-serif;grid-column:1/-1;min-height:50px;padding:0 20px;transition:background .15s}
.submit-btn:hover{background:var(--gd)}
.notice{border-radius:9px;grid-column:1/-1;padding:13px 15px}
.notice-success{background:#eaf6ed;border:1px solid #cae8d2;color:#17653a}
.notice-error{background:#fff0ef;border:1px solid #f4cfcc;color:#9c241b}
/* FOOTER */
.footer{background:#071810;color:rgba(255,255,255,.6);font-size:13px;padding:64px 40px 0}
.footer-inner{display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr;gap:40px;margin:0 auto;max-width:1120px}
.footer-brand{max-width:300px}
.footer-brand-logo{align-items:center;display:flex;gap:10px;margin-bottom:14px}
.footer-brand-logo-mark{align-items:center;background:var(--g);border-radius:10px;color:#fff;display:flex;height:40px;justify-content:center;width:40px}
.footer-brand-logo-mark svg{height:22px;width:22px}
.footer-brand-name{color:#fff;font-size:16px;font-weight:800;letter-spacing:-.01em;line-height:1.2}
.footer-brand-name span{color:rgba(255,255,255,.5);display:block;font-size:10px;font-weight:500;letter-spacing:.06em;text-transform:uppercase}
.footer-brand p{color:rgba(255,255,255,.55);font-size:13px;line-height:1.65;margin-bottom:20px}
.footer-social{display:flex;gap:8px;margin-top:4px}
.footer-social a{align-items:center;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.1);border-radius:8px;color:rgba(255,255,255,.7);display:flex;height:34px;justify-content:center;transition:background .15s,color .15s;width:34px}
.footer-social a:hover{background:var(--g);border-color:var(--g);color:#fff}
.footer-social svg{height:16px;width:16px}
.footer-contact-item{align-items:flex-start;display:flex;gap:9px;margin-bottom:12px}
.footer-contact-icon{background:rgba(8,122,72,.25);border-radius:7px;color:#6ee7b7;flex-shrink:0;height:30px;width:30px;display:flex;align-items:center;justify-content:center;margin-top:1px}
.footer-contact-icon svg{height:14px;width:14px}
.footer-contact-text{color:rgba(255,255,255,.55);font-size:12px;line-height:1.5}
.footer-contact-text strong{color:rgba(255,255,255,.85);display:block;font-size:12px;font-weight:700;margin-bottom:1px}
.footer-contact-text a{color:rgba(255,255,255,.7);display:inline}
.footer-contact-text a:hover{color:#fff}
.footer h4{color:#fff;font-size:12px;font-weight:800;letter-spacing:.07em;margin:0 0 16px;text-transform:uppercase}
.footer ul{list-style:none;margin:0;padding:0}
.footer ul li{margin-bottom:9px}
.footer ul a{color:rgba(255,255,255,.62);display:inline-flex;align-items:center;gap:5px;font-size:13px;transition:color .15s}
.footer ul a:hover{color:#6ee7b7}
.footer ul a::before{content:'›';color:var(--g);font-size:15px;line-height:1}
.footer-divider{border:0;border-top:1px solid rgba(255,255,255,.08);margin:48px auto 0;max-width:1120px}
.footer-bottom{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;font-size:12px;margin:0 auto;max-width:1120px;padding:20px 0 28px}
.footer-bottom-links{display:flex;gap:20px;flex-wrap:wrap}
.footer-bottom-links a{color:rgba(255,255,255,.5);font-size:12px}
.footer-bottom-links a:hover{color:#fff}
.footer-badge{align-items:center;background:rgba(8,122,72,.2);border:1px solid rgba(8,122,72,.35);border-radius:999px;color:#6ee7b7;display:inline-flex;font-size:10px;font-weight:700;gap:5px;letter-spacing:.06em;padding:4px 10px;text-transform:uppercase}
.footer-badge::before{background:#6ee7b7;border-radius:50%;content:'';display:inline-block;height:6px;width:6px}
@media(max-width:900px){
  .footer-inner{grid-template-columns:1fr 1fr}
  .footer-brand{max-width:none;grid-column:1/-1}
  .footer-bottom{flex-direction:column;align-items:flex-start}
}
@media(max-width:600px){
  .footer{padding:48px 18px 0}
  .footer-inner{grid-template-columns:1fr}
  .footer-brand{grid-column:auto}
}
/* END FOOTER */
@media(max-width:900px){
  .features-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .why-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .modules-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .how-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .form-wrap{grid-template-columns:1fr}
  .hero-inner{grid-template-columns:1fr;max-width:700px}
  .hero-copy{text-align:center}
  .hero-sub{margin-left:auto;margin-right:auto}
  .hero-actions,.hero-stats{justify-content:center}
  .hero-stat{padding:0 14px;text-align:center}
  .hero-stat:first-child{padding-left:14px}
  .hero-visual{min-height:320px}
}
@media(max-width:600px){
  .nav{gap:8px;padding:0 12px}
  .nav-logo{height:30px}
  .nav-name{font-size:12px}
  .nav-name span{font-size:8px}
  .nav-right{gap:10px}
  .nav-link:nth-child(2),.nav-link:nth-child(3){display:none}
  .nav-btn{font-size:12px;padding:8px 12px;white-space:nowrap}
  .hero{padding:42px 18px 48px}
  .hero h1{font-size:clamp(28px,7.5vw,32px)}
  .section{padding:48px 18px}.plans-section{padding:48px 18px}.form-section{padding:48px 18px}
  .features-grid{grid-template-columns:1fr}
  .why-grid{grid-template-columns:1fr}
  .modules-grid{grid-template-columns:1fr}
  .how-grid{grid-template-columns:1fr}
  .plans-grid{grid-template-columns:1fr}
  .form-grid{grid-template-columns:1fr}
  .hero-visual{min-height:270px}
  .hero-visual-card{height:260px;max-width:350px}
  .student-portrait{height:112px;width:112px}
  .student-portrait-one{left:24px;top:32px}
  .student-portrait-two{right:22px;top:20px;height:126px;width:126px}
  .student-portrait-three{bottom:30px;left:calc(50% - 56px)}
  .hero-visual-caption{bottom:12px}
  .form-section-title,.plan-preview,.form-note,.submit-btn,.notice{grid-column:1}
  .hero-actions{flex-wrap:nowrap;gap:8px}
  .hero-btn{flex:1;font-size:12px;padding:12px 8px;white-space:nowrap}
  .hero-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));margin-top:24px;padding-top:12px}
  .hero-stat,.hero-stat:first-child{border:0;padding:12px 6px;text-align:center}
  .hero-stat:nth-child(odd){border-right:1px solid rgba(255,255,255,.15)}
  .hero-stat:nth-child(-n+2){border-bottom:1px solid rgba(255,255,255,.15)}
  .hero-stat strong{font-size:18px}
  .footer{padding:30px 18px}
  .footer-inner{grid-template-columns:1fr;gap:22px}
  .footer-brand p{max-width:none}
  .footer-bottom{margin-top:22px}
}
@media(max-width:360px){.nav-link{display:none}}
</style>
</head>
<body>

<!-- NAV -->
<nav class="nav">
    <div class="nav-brand">
        <img class="nav-logo" src="/assets/images/ebas-softwares-logo.png" alt="EBAS SOFTWARES" onerror="this.style.display='none'">
        <div class="nav-name">EBAS SOFTWARES <span>School Management System</span></div>
    </div>
    <div class="nav-right">
        <a class="nav-link" href="#features">Features</a>
        <a class="nav-link" href="#modules">Modules</a>
        <a class="nav-link" href="#plans">Pricing</a>
        <a class="nav-btn" href="/login">Sign in</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero" id="heroSlider">
    <div class="hero-slide active" aria-hidden="true"></div>
    <div class="hero-slide" aria-hidden="true"></div>
    <div class="hero-inner">
        <div class="hero-copy">
            <div class="hero-eyebrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 9 10-5 10 5-10 5L2 9Z"/><path d="M6 11v5c3.5 2.7 8.5 2.7 12 0v-5"/></svg>CBC/CBE School Management System — Kenya</div>
            <h1>Run your school<br><span>smarter, not harder</span></h1>
            <p class="hero-sub">EBAS is a complete, cloud-based school management platform built for Kenyan schools. Manage students, teachers, finance, academics, and more — all in one place.</p>
            <div class="hero-actions">
                <a class="hero-btn hero-btn-white" href="#register">Register your school</a>
                <a class="hero-btn hero-btn-outline" href="#features">See features</a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat"><strong>CBC/CBE</strong><span>Curriculum aligned</span></div>
                <div class="hero-stat"><strong>15+</strong><span>Modules included</span></div>
                <div class="hero-stat"><strong>100%</strong><span>Web-based, no install</span></div>
                <div class="hero-stat"><strong>Multi-role</strong><span>Admin, Teacher, Student, Parent</span></div>
            </div>
        </div>
        <div class="hero-visual" role="img" aria-label="Illustrated portraits of three school students">
            <div class="hero-visual-card">
                <div class="student-portrait student-portrait-one"><img src="/assets/images/student-avatar-female.svg" alt=""></div>
                <div class="student-portrait student-portrait-two"><img src="/assets/images/student-avatar-male.svg" alt=""></div>
                <div class="student-portrait student-portrait-three"><img src="/assets/images/student-avatar-neutral.svg" alt=""></div>
                <div class="hero-visual-caption">
                    <span class="hero-visual-caption-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg></span>
                    <span>Every learner<strong>At the heart of every school</strong></span>
                </div>
            </div>
        </div>
    </div>
    <div class="hero-dots" role="tablist" aria-label="Slide indicators">
        <button class="hero-dot active" role="tab" aria-selected="true" aria-label="Slide 1"></button>
        <button class="hero-dot" role="tab" aria-selected="false" aria-label="Slide 2"></button>
    </div>
</section>
<section class="section" id="features">
    <div class="section-center">
        <div class="section-eyebrow">Why EBAS</div>
        <h2 class="section-title">Everything your school needs</h2>
        <p class="section-sub">From student admission to fee collection, report cards to payroll — EBAS covers every corner of school administration.</p>
    </div>
    <div class="features-grid">

        <div class="feat">
            <div class="feat-top">
                <div class="feat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
                <span class="feat-tag">Students</span>
            </div>
            <h3>Student Management</h3>
            <p>Admissions, profiles, promotions, discipline records, and student portal access — all managed from one dashboard.</p>
            <ul class="feat-list">
                <li>Online &amp; walk-in admission workflows</li>
                <li>Rich student profiles with guardian contacts</li>
                <li>Annual promotion &amp; retention processing</li>
                <li>Discipline incident tracking &amp; follow-up</li>
                <li>Student portal with timetable &amp; results</li>
                <li>Bulk import via Excel/CSV</li>
            </ul>
        </div>

        <div class="feat">
            <div class="feat-top">
                <div class="feat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg></div>
                <span class="feat-tag">Finance</span>
            </div>
            <h3>Finance &amp; Fee Management</h3>
            <p>Generate invoices, record M-Pesa payments, manage scholarships, budgets, expenses, and produce financial reports instantly.</p>
            <ul class="feat-list">
                <li>Automatic invoice generation per class &amp; term</li>
                <li>M-Pesa STK push &amp; manual payment recording</li>
                <li>Scholarship &amp; fee waiver management</li>
                <li>Expense tracking &amp; budget management</li>
                <li>Trial balance &amp; income statement reports</li>
                <li>Bulk fee reminders via SMS to parents</li>
            </ul>
        </div>

        <div class="feat">
            <div class="feat-top">
                <div class="feat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></div>
                <span class="feat-tag">Academics</span>
            </div>
            <h3>CBC/CBE Academics</h3>
            <p>Assessments, grading scales, mark entry, report cards, transcripts, and performance analytics — fully aligned to the Kenyan CBC curriculum.</p>
            <ul class="feat-list">
                <li>CBC strand &amp; sub-strand mark entry</li>
                <li>Formative &amp; summative assessments</li>
                <li>Custom grading scales (letters, rubrics, %)</li>
                <li>Bulk mark import from Excel</li>
                <li>Class &amp; subject performance analytics</li>
                <li>CBC-format report cards &amp; transcripts</li>
            </ul>
        </div>

        <div class="feat">
            <div class="feat-top">
                <div class="feat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg></div>
                <span class="feat-tag">Access Control</span>
            </div>
            <h3>Role-Based Access Control</h3>
            <p>Super Admin, Admin, Teacher, Deputy, Bursar, Student, and Parent roles — each with granular permissions and dedicated portals.</p>
            <ul class="feat-list">
                <li>7 built-in roles with dedicated portals</li>
                <li>Granular permission assignment per role</li>
                <li>Custom role creation</li>
                <li>Complete audit log of all user actions</li>
                <li>Session management &amp; auto-regeneration</li>
                <li>CSRF &amp; rate-limit protection</li>
            </ul>
        </div>

        <div class="feat">
            <div class="feat-top">
                <div class="feat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
                <span class="feat-tag">Communication</span>
            </div>
            <h3>Communication &amp; SMS</h3>
            <p>Send bulk SMS to parents, post announcements, share exam results, and manage internal messaging between staff and students.</p>
            <ul class="feat-list">
                <li>Bulk SMS to parents, staff, or class groups</li>
                <li>Targeted SMS by class, stream, or individual</li>
                <li>In-app announcement board</li>
                <li>Internal staff-to-staff messaging</li>
                <li>Automatic absence alerts to parents</li>
                <li>SMS delivery status tracking</li>
            </ul>
        </div>

        <div class="feat">
            <div class="feat-top">
                <div class="feat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3m0 0L8 7m4-4 4 4M5 13v6h14v-6"/></svg></div>
                <span class="feat-tag">Data &amp; Backups</span>
            </div>
            <h3>Data Export &amp; Backups</h3>
            <p>Export student lists, finance reports, and transcripts to PDF or Excel. Automated school backups keep your data safe at all times.</p>
            <ul class="feat-list">
                <li>Export student lists to PDF &amp; Excel</li>
                <li>Finance reports &amp; trial balance exports</li>
                <li>Bulk report card PDF download</li>
                <li>Automated backups of shared school data</li>
                <li>Configurable backup retention period</li>
                <li>Platform-wide database backups and per-school file storage</li>
            </ul>
        </div>

    </div>
</section>

<!-- WHY CHOOSE US -->
<section class="why-section">
    <div class="section-center">
        <div class="section-eyebrow">Why choose EBAS</div>
        <h2 class="section-title">Built differently, for Kenyan schools</h2>
        <p class="section-sub">We didn't adapt a foreign system — we built EBAS from the ground up for the Kenyan education context.</p>
    </div>
    <div class="why-grid">
        <div class="why-card">
            <span class="why-num">01</span>
            <div class="why-icon"><svg viewBox="0 0 24 24"><path d="m2 9 10-5 10 5-10 5L2 9Z"/><path d="M6 11v5c3.5 2.7 8.5 2.7 12 0v-5"/></svg></div>
            <h3>100% CBC/CBE Aligned</h3>
            <p>Every assessment, grading scale, report card, and transcript is built to match the Kenyan Competency-Based Curriculum exactly — no workarounds needed.</p>
            <ul>
                <li>Strand &amp; sub-strand mark entry</li>
                <li>CBC report card format</li>
                <li>Formative &amp; summative assessments</li>
                <li>Aligned to KICD guidelines</li>
            </ul>
        </div>
        <div class="why-card">
            <span class="why-num">02</span>
            <div class="why-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18m-5 4h2"/></svg></div>
            <h3>M-Pesa Native Integration</h3>
            <p>Parents pay fees directly via M-Pesa STK push. Payments reflect instantly on the student account — no manual reconciliation, no delays.</p>
            <ul>
                <li>STK push to parent phone</li>
                <li>Instant payment confirmation</li>
                <li>Automatic invoice update</li>
                <li>SMS receipt to parent</li>
            </ul>
        </div>
        <div class="why-card">
            <span class="why-num">03</span>
            <div class="why-icon"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg></div>
            <h3>Enterprise-Grade Security</h3>
            <p>Your school's records live in the shared platform database and are isolated using a unique tenant ID and access controls. Argon2id password hashing, CSRF protection, and full audit trails are included.</p>
            <ul>
                <li>Unique tenant ID and school-scoped data access</li>
                <li>Argon2id password hashing</li>
                <li>Complete audit trail</li>
                <li>Role-based access control</li>
            </ul>
        </div>
        <div class="why-card">
            <span class="why-num">04</span>
            <div class="why-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/></svg></div>
            <h3>Works on Any Device</h3>
            <p>EBAS is fully web-based and mobile-first. Teachers mark attendance on a phone, parents check results on a tablet, admins manage finance on a laptop — all from a browser.</p>
            <ul>
                <li>Mobile-first responsive design</li>
                <li>PWA — install like an app</li>
                <li>Works on 2G/3G connections</li>
                <li>No software to install</li>
            </ul>
        </div>
        <div class="why-card">
            <span class="why-num">05</span>
            <div class="why-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
            <h3>Dedicated Onboarding Support</h3>
            <p>You're not left alone after registration. Our team walks you through setup, data import, and staff training — so your school is productive from day one.</p>
            <ul>
                <li>Guided setup walkthrough</li>
                <li>Student &amp; staff data import</li>
                <li>Staff training session</li>
                <li>Ongoing email &amp; phone support</li>
            </ul>
        </div>
        <div class="why-card">
            <span class="why-num">06</span>
            <div class="why-icon"><svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></div>
            <h3>All Modules, One Price</h3>
            <p>Every module — finance, academics, library, transport, HR, e-learning, and more — is included in your subscription. No surprise add-on fees as your school grows.</p>
            <ul>
                <li>16+ modules included</li>
                <li>No per-module charges</li>
                <li>Unlimited users per role</li>
                <li>Free feature updates</li>
            </ul>
        </div>
    </div>
</section>

<!-- PROMO POPUP -->
<div class="promo-backdrop" id="promoBackdrop" role="dialog" aria-modal="true" aria-labelledby="promoTitle">
    <div class="promo-box">
        <div class="promo-top">
            <div class="promo-top-bg" aria-hidden="true"></div>
            <button class="promo-close" id="promoClose" aria-label="Close offer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
            <div class="promo-badge">&#127881; Limited-time offer &mdash; 2027</div>
            <div class="promo-pct"><span>50</span>%</div>
            <div class="promo-off">OFF for new school registrations</div>
            <div class="promo-timer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                Offer valid throughout 2027
            </div>
        </div>
        <div class="promo-body">
            <h3 id="promoTitle">Register your school in 2027 &amp; save big</h3>
            <p>All new schools that register on the EBAS platform in 2027 receive <strong>50% off their first year's subscription</strong> — on any plan. Full access to all 16+ modules from day one.</p>
            <div class="promo-perks">
                <div class="promo-perk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>All 16+ modules included</div>
                <div class="promo-perk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>50% off first year</div>
                <div class="promo-perk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>Free onboarding support</div>
                <div class="promo-perk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>No credit card required</div>
            </div>
            <a class="promo-cta" href="#register" id="promoCtaBtn">Claim your 50% discount &rarr;</a>
            <span class="promo-dismiss" id="promoDismiss">No thanks, I'll pay full price</span>
        </div>
    </div>
</div>

<svg class="icon-sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <symbol id="icon-students" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
    <symbol id="icon-teachers" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0M19 8h3m-1.5-1.5v3"/></symbol>
    <symbol id="icon-finance" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18m-5 4h2"/></symbol>
    <symbol id="icon-academics" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m8 14 4-4 4 3 5-7"/></symbol>
    <symbol id="icon-reports" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8m-8 4h8"/></symbol>
    <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01"/></symbol>
    <symbol id="icon-attendance" viewBox="0 0 24 24"><path d="M9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></symbol>
    <symbol id="icon-library" viewBox="0 0 24 24"><path d="M12 7v14m0-14C10.5 5.7 8.6 5 6.5 5A10 10 0 0 0 3 5.6v14A10 10 0 0 1 6.5 19c2.1 0 4 .7 5.5 2m0-14c1.5-1.3 3.4-2 5.5-2a10 10 0 0 1 3.5.6v14a10 10 0 0 0-3.5-.6c-2.1 0-4 .7-5.5 2"/></symbol>
    <symbol id="icon-transport" viewBox="0 0 24 24"><path d="M5 17h14l1-8H4l1 8Zm-1 0v2h2m14-2v2h-2M4 9l2-5h12l2 5M7 13h.01M17 13h.01"/></symbol>
    <symbol id="icon-messages" viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/></symbol>
    <symbol id="icon-hr" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
    <symbol id="icon-elearning" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="m10 8 5 2.5-5 2.5zM8 21h8m-4-4v4"/></symbol>
    <symbol id="icon-governance" viewBox="0 0 24 24"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-5h6v5M9 10h.01M15 10h.01M9 13h.01M15 13h.01"/></symbol>
    <symbol id="icon-security" viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></symbol>
    <symbol id="icon-analytics" viewBox="0 0 24 24"><path d="M3 3v18h18M8 16v-5m5 5V6m5 10v-8"/></symbol>
    <symbol id="icon-platform" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/></symbol>
</svg>

<!-- MODULES -->
<section class="section modules-bg" id="modules">
    <div class="section-center">
        <div class="section-eyebrow">Platform modules</div>
        <h2 class="section-title">One platform, every module</h2>
        <p class="section-sub">All modules are included — no hidden add-ons or extra charges per feature.</p>
    </div>
    <div class="modules-grid">
        <div class="mod" role="button" tabindex="0" data-mod="students"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-students"/></svg></div><div><div class="mod-name">Student Management</div><div class="mod-desc">Admissions, profiles, promotions</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="teachers"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-teachers"/></svg></div><div><div class="mod-name">Teacher Management</div><div class="mod-desc">Profiles, classes, subjects</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="finance"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-finance"/></svg></div><div><div class="mod-name">Finance &amp; Fees</div><div class="mod-desc">Invoices, payments, reports</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="academics"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-academics"/></svg></div><div><div class="mod-name">CBC Academics</div><div class="mod-desc">Assessments, grading, marks</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="reports"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-reports"/></svg></div><div><div class="mod-name">Report Cards</div><div class="mod-desc">Transcripts, performance trends</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="timetable"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-calendar"/></svg></div><div><div class="mod-name">Timetable</div><div class="mod-desc">Auto-generate class schedules</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="attendance"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-attendance"/></svg></div><div><div class="mod-name">Attendance</div><div class="mod-desc">Daily class attendance tracking</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="library"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-library"/></svg></div><div><div class="mod-name">Library</div><div class="mod-desc">Books, loans, members, overdue</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="transport"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-transport"/></svg></div><div><div class="mod-name">Transport</div><div class="mod-desc">Vehicles, routes, allocations</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="communication"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-messages"/></svg></div><div><div class="mod-name">Communication</div><div class="mod-desc">SMS, announcements, messaging</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="hr"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-hr"/></svg></div><div><div class="mod-name">HR &amp; Payroll</div><div class="mod-desc">Staff, leave, payslips</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="elearning"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-elearning"/></svg></div><div><div class="mod-name">E-Learning</div><div class="mod-desc">Courses, lessons, online exams</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="governance"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-governance"/></svg></div><div><div class="mod-name">Governance</div><div class="mod-desc">Board members, meetings</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="security"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-security"/></svg></div><div><div class="mod-name">Security &amp; Audit</div><div class="mod-desc">Audit logs, role permissions</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="analytics"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-analytics"/></svg></div><div><div class="mod-name">Analytics</div><div class="mod-desc">Platform-wide reporting</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
        <div class="mod" role="button" tabindex="0" data-mod="saas"><div class="mod-dot"><svg aria-hidden="true"><use href="#icon-platform"/></svg></div><div><div class="mod-name">Multi-tenant SaaS</div><div class="mod-desc">Unique school IDs with isolated records in one shared database</div></div><span class="mod-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg></span></div>
    </div>
</section>

<!-- MODULE MODAL -->
<div class="mod-modal-backdrop" id="modModal" role="dialog" aria-modal="true" aria-labelledby="modModalTitle">
    <div class="mod-modal">
        <button class="mod-modal-close" id="modModalClose" aria-label="Close">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
        <div class="mod-modal-header">
            <div class="mod-modal-icon" id="modModalIcon"></div>
            <div><div class="mod-modal-title" id="modModalTitle"></div><div class="mod-modal-subtitle" id="modModalSubtitle"></div></div>
        </div>
        <p class="mod-modal-desc" id="modModalDesc"></p>
        <ul class="mod-modal-features" id="modModalFeatures"></ul>
        <a class="mod-modal-cta" href="#register">Register your school to access this module &rarr;</a>
    </div>
</div>

<!-- HOW IT WORKS -->
<section class="section">
    <div class="section-center">
        <div class="section-eyebrow">Getting started</div>
        <h2 class="section-title">Up and running in 4 steps</h2>
        <p class="section-sub">No software to install. No IT team required. Just register and start managing your school.</p>
    </div>
    <div class="how-grid">
        <div class="how-step"><div class="how-num">1</div><h3>Submit registration</h3><p>Fill in your school name, administrator details, and choose a plan. Takes less than 2 minutes.</p></div>
        <div class="how-step"><div class="how-num">2</div><h3>Admin review</h3><p>Our platform team reviews your request, assigns your school a unique tenant ID, and prepares its isolated records in the shared database.</p></div>
        <div class="how-step"><div class="how-num">3</div><h3>Receive credentials</h3><p>You receive a secure temporary password. Sign in and change it immediately on first login.</p></div>
        <div class="how-step"><div class="how-num">4</div><h3>Start managing</h3><p>Add students, teachers, classes, and fee structures. Your school is live and ready to use.</p></div>
    </div>
</section>

<!-- PLANS -->
<section class="plans-section" id="plans">
    <div class="section-center">
        <div class="section-eyebrow">Pricing</div>
        <h2 class="section-title">Simple, transparent pricing</h2>
        <p class="section-sub">All plans include every module. Termly prices cover three months; yearly prices cover a full year. Any one-time setup fee is shown separately.</p>
    </div>
    <div class="plans-grid">
        <?php foreach ($plans ?? [] as $plan):
            $isFeatured = strtolower($plan['name']) === 'standard';
            $students = (int)($plan['max_students'] ?? 0);
            $studentsLabel = $students >= 10000 ? 'Unlimited students' : 'Up to ' . number_format($students) . ' students';
            $termlyPrice = round((float)($plan['price_monthly'] ?? 0) * 3, 2);
            $annualPrice = (float)($plan['price_annually'] ?? 0);
            $setupFee = (float)($plan['setup_fee'] ?? 0);
            $features = [];
            if (!empty($plan['features'])) {
                $decoded = is_string($plan['features']) ? json_decode($plan['features'], true) : $plan['features'];
                $features = is_array($decoded) ? $decoded : [];
            }
        ?>
        <div class="plan-card <?= $isFeatured ? 'featured' : '' ?>">
            <?php if ($isFeatured): ?><div class="plan-badge">Most Popular</div><?php endif; ?>
            <div class="plan-name"><?= $h($plan['name']) ?></div>
            <div class="plan-price">
                <strong><?= $h($kes($termlyPrice)) ?></strong><span>per term</span>
            </div>
            <div class="plan-annual-price"><strong><?= $h($kes($annualPrice)) ?></strong> per year</div>
            <div class="plan-setup">One-time setup fee: <?= $h($kes($setupFee)) ?></div>
            <div class="plan-students"><?= $h($studentsLabel) ?></div>
            <?php if (!empty($plan['description'])): ?>
                <p style="color:var(--mut);font-size:12px;margin-bottom:12px"><?= $h($plan['description']) ?></p>
            <?php endif; ?>
            <ul class="plan-features">
                <?php foreach ($features as $feat): ?>
                    <li><?= $h($feat) ?></li>
                <?php endforeach; ?>
                <?php if (empty($features)): ?>
                    <li>All platform modules</li>
                    <li>School-scoped access in the shared database</li>
                    <li>Email &amp; SMS support</li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- REGISTRATION FORM -->
<section class="form-section" id="register">
    <div class="form-wrap">
        <div class="form-left">
            <div style="color:#6ee7b7;font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;margin-bottom:14px">Get started today</div>
            <h2>Register your school now</h2>
            <p>Join schools already using EBAS to streamline administration, improve fee collection, and deliver better education outcomes.</p>
            <div class="form-trust">
                <div class="form-trust-item"><div class="form-trust-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg></div>No credit card required to register</div>
                <div class="form-trust-item"><div class="form-trust-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg></div>Your school records are scoped by a unique tenant ID</div>
                <div class="form-trust-item"><div class="form-trust-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m13 2-3 8h7l-6 12 2-9H6l7-11Z"/></svg></div>Provisioned within 24 hours of approval</div>
                <div class="form-trust-item"><div class="form-trust-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/></svg></div>Dedicated onboarding support included</div>
            </div>
        </div>
        <div class="form-card">
            <?php if (!empty($success)): ?><div class="notice notice-success" role="status"><?= $h($success) ?></div><?php endif; ?>
            <?php if (!empty($error)): ?><div class="notice notice-error" role="alert"><?= $h($error) ?></div><?php endif; ?>
            <form class="form-grid" method="post" action="/register-school">
                <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                <div class="form-section-title">School details</div>
                <label>School name
                    <input id="school-name" type="text" name="school_name" required minlength="2" maxlength="255" autocomplete="organization" placeholder="Greenfield Academy">
                </label>
                <label>School URL slug
                    <input id="school-slug" type="text" name="slug" required maxlength="59" pattern="[a-zA-Z0-9]+(-[a-zA-Z0-9]+)*" title="Letters, numbers, and hyphens only." placeholder="greenfield-academy">
                </label>
                <div class="form-section-title">School profile and contact</div>
                <label>Number of students
                    <input type="number" name="student_count" required min="0" max="1000000" step="1" inputmode="numeric" placeholder="450">
                </label>
                <label>Number of teachers
                    <input type="number" name="teacher_count" required min="0" max="100000" step="1" inputmode="numeric" placeholder="28">
                </label>
                <label>School location
                    <input type="text" name="school_location" required minlength="2" maxlength="255" autocomplete="address-level2" placeholder="Kisumu, Kenya">
                </label>
                <label>School contact person
                    <input type="text" name="contact_person" required minlength="2" maxlength="200" autocomplete="name" placeholder="Jane Wanjiku">
                </label>
                <label>School contact phone
                    <input type="tel" name="contact_phone" required maxlength="30" autocomplete="tel" inputmode="tel" placeholder="+254 712 345 678">
                </label>
                <div class="form-section-title">Administrator</div>
                <label>Full name
                    <input type="text" name="admin_name" required minlength="2" maxlength="200" autocomplete="name" placeholder="Jane Wanjiku">
                </label>
                <label>Login email
                    <input type="email" name="admin_email" required maxlength="255" autocomplete="email" placeholder="admin@greenfield.ac.ke">
                </label>
                <div class="form-section-title">Choose a plan</div>
                <label style="grid-column:1/-1">Subscription plan
                    <select id="plan" name="plan" required>
                        <?php foreach ($plans ?? [] as $plan): ?>
                            <option value="<?= $h($plan['code']) ?>"
                                data-termly="<?= $h(round((float)($plan['price_monthly'] ?? 0) * 3, 2)) ?>"
                                data-annual="<?= $h($plan['price_annually'] ?? 0) ?>"
                                data-setup="<?= $h($plan['setup_fee'] ?? 0) ?>"
                                data-students="<?= $h($plan['max_students'] ?? 0) ?>">
                                <?= $h($plan['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="plan-preview" id="plan-details" aria-live="polite"></div>
                <p class="form-note">Your request is reviewed before a school tenant and administrator account are provisioned in the shared platform database. The administrator must change the temporary password at first login.</p>
                <button class="submit-btn" type="submit">Submit school registration &rarr;</button>
            </form>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-inner">

        <!-- Brand + social -->
        <div class="footer-brand">
            <div class="footer-brand-logo">
                <div class="footer-brand-logo-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 9 10-5 10 5-10 5L2 9Z"/><path d="M6 11v5c3.5 2.7 8.5 2.7 12 0v-5"/></svg></div>
                <div class="footer-brand-name"><?= $h($footerCompanyName) ?><span>School Management System</span></div>
            </div>
            <p>A complete CBC/CBE school management platform built for Kenyan schools. Manage students, teachers, finance, academics, and more — all in one place.</p>
            <div class="footer-badge">Kenya CBC/CBE Aligned</div>
            <div class="footer-social" style="margin-top:16px">
                <a href="#" aria-label="Facebook" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                </a>
                <a href="#" aria-label="Twitter / X" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                </a>
                <a href="#" aria-label="LinkedIn" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg>
                </a>
                <a href="#" aria-label="YouTube" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46A2.78 2.78 0 0 0 1.46 6.42 29 29 0 0 0 1 12a29 29 0 0 0 .46 5.58 2.78 2.78 0 0 0 1.95 1.96C5.12 20 12 20 12 20s6.88 0 8.59-.46a2.78 2.78 0 0 0 1.96-1.96A29 29 0 0 0 23 12a29 29 0 0 0-.46-5.58z"/><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02" fill="#071810"/></svg>
                </a>
            </div>
        </div>

        <!-- Contact -->
        <div>
            <h4>Contact us</h4>
            <?php if ($footerEmail !== ''): ?>
            <div class="footer-contact-item">
                <div class="footer-contact-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg></div>
                <div class="footer-contact-text"><strong>Email</strong><a href="mailto:<?= $h($footerEmail) ?>"><?= $h($footerEmail) ?></a></div>
            </div>
            <?php endif; ?>
            <?php if ($footerPhone !== ''): ?>
            <div class="footer-contact-item">
                <div class="footer-contact-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.27h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.91a16 16 0 0 0 6.06 6.06l.91-.91a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.73 16.92z"/></svg></div>
                <div class="footer-contact-text"><strong>Phone</strong><a href="tel:<?= $h(preg_replace('/[^0-9+]/', '', $footerPhone)) ?>"><?= $h($footerPhone) ?></a></div>
            </div>
            <?php endif; ?>
            <?php if ($footerAddress !== ''): ?>
            <div class="footer-contact-item">
                <div class="footer-contact-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
                <div class="footer-contact-text"><strong>Address</strong><?= nl2br($h($footerAddress)) ?></div>
            </div>
            <?php endif; ?>
            <?php if ($footerWebsite !== ''): ?>
            <div class="footer-contact-item">
                <div class="footer-contact-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/></svg></div>
                <div class="footer-contact-text"><strong>Website</strong><a href="<?= $h($footerWebsite) ?>" target="_blank" rel="noopener noreferrer"><?= $h($footerWebsite) ?></a></div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Platform links -->
        <div>
            <h4>Platform</h4>
            <ul>
                <li><a href="#features">Features</a></li>
                <li><a href="#modules">All modules</a></li>
                <li><a href="#plans">Pricing &amp; plans</a></li>
                <li><a href="#register">Register your school</a></li>
                <li><a href="/login">Administrator login</a></li>
            </ul>
            <h4 style="margin-top:24px">Modules</h4>
            <ul>
                <li><a href="#modules">Student Management</a></li>
                <li><a href="#modules">Finance &amp; Fees</a></li>
                <li><a href="#modules">CBC Academics</a></li>
                <li><a href="#modules">HR &amp; Payroll</a></li>
                <li><a href="#modules">E-Learning</a></li>
            </ul>
        </div>

        <!-- Company links -->
        <div>
            <h4>Company</h4>
            <ul>
                <li><a href="#">About us</a></li>
                <li><a href="#">Blog &amp; updates</a></li>
                <li><a href="#">Careers</a></li>
                <li><a href="#">Partners</a></li>
                <li><a href="#">Press kit</a></li>
            </ul>
            <h4 style="margin-top:24px">Support</h4>
            <ul>
                <li><a href="#">Help centre</a></li>
                <li><a href="#">Documentation</a></li>
                <li><a href="#">System status</a></li>
                <?php if ($footerEmail !== ''): ?>
                <li><a href="mailto:<?= $h($footerEmail) ?>">Email support</a></li>
                <?php endif; ?>
            </ul>
        </div>

    </div>

    <hr class="footer-divider">
    <div class="footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= $h($footerCompanyName) ?>. All rights reserved. Built for Kenyan schools.</span>
        <div class="footer-bottom-links">
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
            <a href="#">Cookie Policy</a>
            <a href="#">Data Protection</a>
        </div>
    </div>
</footer>

<script>
// PROMO POPUP
(function(){
  const bd = document.getElementById('promoBackdrop');
  const close = document.getElementById('promoClose');
  const dismiss = document.getElementById('promoDismiss');
  const cta = document.getElementById('promoCtaBtn');
  function openPromo(){ bd.classList.add('open'); document.body.style.overflow='hidden'; }
  function closePromo(){ bd.classList.remove('open'); document.body.style.overflow=''; }
  setTimeout(openPromo, 2500);
  close.addEventListener('click', closePromo);
  dismiss.addEventListener('click', closePromo);
  bd.addEventListener('click', e=>{ if(e.target===bd) closePromo(); });
  document.addEventListener('keydown', e=>{ if(e.key==='Escape') closePromo(); });
  cta.addEventListener('click', closePromo);
})();
(function(){
  const slides = document.querySelectorAll('#heroSlider .hero-slide');
  const dots   = document.querySelectorAll('#heroSlider .hero-dot');
  let cur = 0, timer;
  function goTo(n) {
    slides[cur].classList.remove('active');
    dots[cur].classList.remove('active');
    dots[cur].setAttribute('aria-selected','false');
    cur = (n + slides.length) % slides.length;
    slides[cur].classList.add('active');
    dots[cur].classList.add('active');
    dots[cur].setAttribute('aria-selected','true');
  }
  function next() { goTo(cur + 1); }
  function start() { timer = setInterval(next, 3000); }
  function stop()  { clearInterval(timer); }
  dots.forEach((d, i) => d.addEventListener('click', () => { stop(); goTo(i); start(); }));
  start();
})();
const schoolName = document.getElementById('school-name');
const schoolSlug = document.getElementById('school-slug');
let slugEdited = false;
schoolSlug.addEventListener('input', () => { slugEdited = true; });
schoolName.addEventListener('input', () => {
    if (slugEdited) return;
    schoolSlug.value = schoolName.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
});
const planSelect = document.getElementById('plan');
const planDetails = document.getElementById('plan-details');
const fmt = v => 'KES ' + Number(v || 0).toLocaleString('en-KE', {maximumFractionDigits: 2});
const updatePlan = () => {
    const s = planSelect.options[planSelect.selectedIndex];
    if (!s) { planDetails.textContent = 'No plans available.'; return; }
    const students = Number(s.dataset.students || 0);
    const sl = students >= 10000 ? 'Unlimited students' : 'Up to ' + students.toLocaleString() + ' students';
    planDetails.innerHTML = '<strong>' + s.textContent.trim() + '</strong> &mdash; ' + sl
        + ' &middot; Per term: ' + fmt(s.dataset.termly)
        + ' &middot; Per year: ' + fmt(s.dataset.annual)
        + ' &middot; <span class="plan-preview-setup">One-time setup fee: ' + fmt(s.dataset.setup) + '</span>';
};
planSelect.addEventListener('change', updatePlan);
updatePlan();
// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) { e.preventDefault(); target.scrollIntoView({behavior: 'smooth', block: 'start'}); }
    });
});
// MODULE MODAL
const MOD_DATA = {
  students:{
    icon:'#icon-students',title:'Student Management',subtitle:'Admissions · Profiles · Promotions · Discipline',
    desc:'A complete student lifecycle management system — from first admission through annual promotions. Every learner has a rich profile with academic history, fee records, and parent contacts in one place.',
    features:['Online and walk-in admission workflows with document uploads','Student profiles: photo, guardian contacts, medical notes','Class enrolment and stream assignment','Annual promotion and retention processing','Discipline incident recording and follow-up tracking','Student portal with personal timetable and results','Bulk data import via Excel/CSV','Printable student ID cards and admission letters']
  },
  teachers:{
    icon:'#icon-teachers',title:'Teacher Management',subtitle:'Profiles · Classes · Subjects · Duty Roster',
    desc:'Manage your entire teaching staff from a single dashboard. Assign subjects, track qualifications, manage duty rosters, and give each teacher a dedicated portal.',
    features:['Staff profiles with qualifications, TSC number, and photo','Subject and class assignment per teacher','Duty roster and timetable allocation','Leave application and approval workflow','Teacher portal with class lists and mark entry','Performance and workload reporting','Document uploads (certificates, contracts)','Secure photo storage served through authenticated routes']
  },
  finance:{
    icon:'#icon-finance',title:'Finance & Fee Management',subtitle:'Invoices · M-Pesa · Budgets · Reports',
    desc:'End-to-end school finance management with M-Pesa integration. Generate fee invoices, record payments, manage scholarships, track expenses, and produce audit-ready financial reports.',
    features:['Fee structure setup per class and term','Automatic invoice generation for all students','M-Pesa STK push and manual payment recording','Scholarship and fee waiver management','Expense tracking and budget management','Accounts payable and receivable','Trial balance and income statement reports','Bulk fee reminders via SMS to parents']
  },
  academics:{
    icon:'#icon-academics',title:'CBC Academics',subtitle:'Assessments · Grading · Mark Entry · Strands',
    desc:'Fully aligned to the Kenyan Competency-Based Curriculum (CBC). Configure assessment types, enter marks by strand and sub-strand, apply grading scales, and generate performance analytics.',
    features:['CBC strand and sub-strand assessment setup','Formative and summative assessment management','Teacher mark entry with validation','Custom grading scales (letters, rubrics, percentages)','Class and subject performance analytics','Term and year-end grade computation','Bulk mark import from Excel','Audit log of all mark changes']
  },
  reports:{
    icon:'#icon-reports',title:'Report Cards & Transcripts',subtitle:'CBC Report Cards · Transcripts · Performance Trends',
    desc:'Generate professional CBC-compliant report cards and transcripts at the click of a button. Track individual student performance trends across terms and years.',
    features:['CBC-format report cards with strand scores and teacher remarks','Bulk report card generation and PDF download','Individual student transcripts','Performance trend charts per student','Class ranking and top-performer lists','Parent-accessible report card portal','Custom school letterhead and branding','Print-ready A4 and A5 layouts']
  },
  timetable:{
    icon:'#icon-calendar',title:'Timetable',subtitle:'Auto-generate · Conflict Detection · Teacher Allocation',
    desc:'Build and publish class timetables with automatic conflict detection. Assign teachers to periods, manage room allocation, and share timetables with staff and students instantly.',
    features:['Drag-and-drop timetable builder','Automatic teacher conflict detection','Room and lab allocation','Per-class and per-teacher timetable views','Publish timetables to teacher and student portals','Print-ready timetable export','Support for double periods and free periods','Term-based timetable versioning']
  },
  attendance:{
    icon:'#icon-attendance',title:'Attendance',subtitle:'Daily Tracking · Registers · Parent Alerts',
    desc:'Record and monitor daily class attendance for every student. Generate attendance registers, identify chronic absentees, and automatically alert parents via SMS.',
    features:['Daily class attendance marking by teachers','Morning assembly and period-by-period options','Attendance register printouts','Absentee reports by class, student, or date range','Automatic SMS alert to parent on absence','Monthly and termly attendance summaries','Late arrival and early departure logging','Integration with student discipline module']
  },
  library:{
    icon:'#icon-library',title:'Library Management',subtitle:'Books · Loans · Members · Overdue Fines',
    desc:'A full library management system for school libraries. Catalogue books, manage member borrowing, track overdue items, and generate inventory and loan reports.',
    features:['Book catalogue with ISBN, author, category, and copies','Member registration (students and staff)','Book loan and return processing','Overdue detection and fine calculation','Reservation and hold queue','Low-stock and missing-book alerts','Inventory and loan history reports','Barcode-ready book labels']
  },
  transport:{
    icon:'#icon-transport',title:'Transport Management',subtitle:'Vehicles · Routes · Allocations · Trips',
    desc:'Manage your school fleet, define bus routes, allocate students to routes, record trip attendance, and track maintenance schedules — all integrated with school finance for transport fee billing.',
    features:['Vehicle register with capacity and insurance details','Route and stop management','Student-to-route allocation','Daily trip attendance recording','Driver and conductor profiles','Maintenance schedule and service history','Transport fee billing integrated with finance module','School trip approval workflow']
  },
  communication:{
    icon:'#icon-messages',title:'Communication',subtitle:'SMS · Announcements · Internal Messaging',
    desc:'Keep parents, students, and staff informed with bulk SMS, in-app announcements, and an internal messaging centre. Send exam results, fee reminders, and school notices instantly.',
    features:['Bulk SMS to parents, students, or staff groups','Targeted SMS by class, stream, or individual','In-app announcement board','Internal staff-to-staff messaging','Notification centre for system events','SMS delivery status tracking','Scheduled message sending','SMS usage and cost reporting']
  },
  hr:{
    icon:'#icon-hr',title:'HR & Payroll',subtitle:'Staff · Leave · Payroll · Payslips',
    desc:'Manage your entire workforce from recruitment to payslip. Handle leave applications, compute monthly payroll with statutory deductions, and generate payslips for every staff member.',
    features:['Staff register with employment details and contracts','Leave types, balances, and approval workflow','Monthly payroll computation','PAYE, NHIF, NSSF, and HELB deductions','Net pay calculation and payslip generation','Bulk payslip PDF download and email','Payroll summary and cost reports','Staff headcount and turnover analytics']
  },
  elearning:{
    icon:'#icon-elearning',title:'E-Learning',subtitle:'Courses · Lessons · Assignments · Online Exams',
    desc:'Extend learning beyond the classroom. Teachers create courses and lessons, students access content from any device, and online exams can be set with automatic marking.',
    features:['Course and lesson creation by teachers','File, video, and text content uploads','Student enrolment and progress tracking','Assignment submission and grading','Online exam builder with timer','Automatic marking for objective questions','Student performance dashboard','Discussion boards per course']
  },
  governance:{
    icon:'#icon-governance',title:'Governance',subtitle:'Board Members · Meetings · Resolutions',
    desc:'Maintain a digital record of your Board of Management (BOM) or PTA. Track member terms, record meeting minutes, and store resolutions and policy documents.',
    features:['Board member register with roles and term dates','Meeting scheduling and agenda management','Minutes and resolution recording','Document and policy file uploads','Member attendance tracking','Term expiry alerts','Printable meeting reports','Governance audit trail']
  },
  security:{
    icon:'#icon-security',title:'Security & Audit',subtitle:'RBAC · Audit Logs · Permissions · Sessions',
    desc:'Enterprise-grade security built into every layer. Role-based access control ensures each user sees only what they should, while a complete audit trail records every action taken in the system.',
    features:['5 default roles: Super Admin, Admin, Teacher, Student, Parent','Granular permission assignment per role','Custom role creation','Complete audit log of all user actions','Failed login attempt tracking and rate limiting','Session management with automatic regeneration','IP address and user-agent logging','CSRF protection on all state-changing requests']
  },
  analytics:{
    icon:'#icon-analytics',title:'Analytics & Reporting',subtitle:'Platform-wide · Academic · Finance · Enrolment',
    desc:'Get a bird\'s-eye view of your school with platform-wide analytics. Track enrolment trends, academic performance, fee collection rates, and staff metrics from a single dashboard.',
    features:['School-wide KPI dashboard','Enrolment trends by year and class','Academic performance heatmaps','Fee collection rate and outstanding balance charts','Attendance rate trends','Staff headcount and leave analytics','Custom date-range report builder','Export reports to PDF and Excel']
  },
  saas:{
    icon:'#icon-platform',title:'Multi-tenant SaaS',subtitle:'Unique Tenant IDs · Custom Subdomains · Per-school Config',
    desc:'All schools use the shared platform database. Each school receives a unique tenant ID, and school records are scoped to that ID with access controls. Each tenant can have its own subdomain, branding, and configuration.',
    features:['Shared MySQL database with tenant-ID isolation','Custom subdomain per school (school.ebas.co.ke)','Per-school branding and logo','Independent user and role management','Tenant-scoped access controls','Automated provisioning within 24 hours','Platform-wide database backups and per-school file storage','Super-admin platform dashboard for all tenants']
  }
};
const backdrop = document.getElementById('modModal');
const modalClose = document.getElementById('modModalClose');
const modalIcon = document.getElementById('modModalIcon');
const modalTitle = document.getElementById('modModalTitle');
const modalSubtitle = document.getElementById('modModalSubtitle');
const modalDesc = document.getElementById('modModalDesc');
const modalFeatures = document.getElementById('modModalFeatures');
function openModal(key) {
  const d = MOD_DATA[key]; if (!d) return;
  modalIcon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="' + d.icon + '"/></svg>';
  modalTitle.textContent = d.title;
  modalSubtitle.textContent = d.subtitle;
  modalDesc.textContent = d.desc;
  modalFeatures.innerHTML = d.features.map(f => '<li>' + f + '</li>').join('');
  backdrop.classList.add('open');
  document.body.style.overflow = 'hidden';
  modalClose.focus();
}
function closeModal() {
  backdrop.classList.remove('open');
  document.body.style.overflow = '';
}
document.querySelectorAll('.mod[data-mod]').forEach(card => {
  card.addEventListener('click', () => openModal(card.dataset.mod));
  card.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openModal(card.dataset.mod); } });
});
modalClose.addEventListener('click', closeModal);
backdrop.addEventListener('click', e => { if (e.target === backdrop) closeModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>
</body>
</html>
