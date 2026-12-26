<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php
    $titre = 'Jalon · Le suivi des dossiers de transit, du premier document à la livraison';
    $description = 'Jalon réunit dossiers, conteneurs, documents et factures dans une seule application, pensée pour les transitaires du Port de Lomé. Chaque jalon daté, chaque client informé.';
@endphp
<title>{{ $titre }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ url('/') }}">
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Jalon">
<meta property="og:locale" content="fr_FR">
<meta property="og:title" content="{{ $titre }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ url('/') }}">
<meta property="og:image" content="{{ asset('img/og-jalon.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Interface Jalon : les neuf jalons d’un dossier de transit">
<meta name="twitter:card" content="summary_large_image">
<script>
document.documentElement.classList.add('js');
</script>
@vite(['resources/css/global.css', 'resources/js/app.js'])
<style>
/* ==========================================================================
   Vitrine Jalon — charte de l'application, néomorphisme très discret.
   ========================================================================== */
html{scroll-behavior:smooth}
body{margin:0;background:var(--c-page);color:var(--c-ink);overflow-x:clip;-webkit-font-smoothing:antialiased}
.vt{max-width:1180px;margin:0 auto;padding:0 24px}
.vt a{text-underline-offset:3px}
.saut{position:absolute;left:12px;top:-64px;z-index:60;display:inline-flex;align-items:center;min-height:44px;padding:0 20px;border-radius:0 0 12px 12px;background:var(--c-ink);color:var(--c-page);font-size:.92rem;font-weight:600;text-decoration:none}
.saut:focus{top:0}
section[id]{scroll-margin-top:86px}
:root{--ease:cubic-bezier(.2,.7,.1,1);--vt-hair:1px solid var(--c-line)}

.js [data-r]{opacity:0;transform:translateY(18px);transition:opacity .6s var(--ease),transform .6s var(--ease);transition-delay:calc(var(--d,0)*80ms)}
.js [data-r].vu{opacity:1;transform:none}
@keyframes monte{from{transform:translateY(105%)}to{transform:none}}
@keyframes fondu{from{opacity:0}to{opacity:1}}
@keyframes derive{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(-26px,18px,0)}}
.ln{display:block;overflow:hidden;padding-bottom:.06em}
.ln>span{display:block;transform:translateY(105%);animation:monte .8s var(--ease) forwards;animation-delay:calc(var(--i,0)*110ms + 120ms)}
@media (prefers-reduced-motion:reduce){
  *,*::before,*::after{animation:none!important;transition:none!important}
  html{scroll-behavior:auto}
  .js [data-r]{opacity:1;transform:none}.ln>span{transform:none}
}

/* ---------- Navigation Capsule (Apple Glass flottante) ---------- */
.vt-barre-wrap{position:fixed;top:0;left:0;right:0;z-index:40;padding:12px 16px 0;pointer-events:none}
.vt-barre{pointer-events:auto;max-width:1140px;margin:0 auto;padding:6px 10px 6px 18px;border-radius:999px;background:color-mix(in srgb,var(--c-surface) 78%,transparent);backdrop-filter:blur(22px) saturate(180%);-webkit-backdrop-filter:blur(22px) saturate(180%);border:1px solid color-mix(in srgb,var(--c-line) 85%,transparent);box-shadow:0 4px 20px rgba(0,0,0,.06),0 1px 2px rgba(0,0,0,.04);transition:background .28s var(--ease),border-color .28s var(--ease),box-shadow .28s var(--ease)}
.vt-barre.defile{background:color-mix(in srgb,var(--c-surface) 90%,transparent);border-color:var(--c-line-fort);box-shadow:0 12px 34px rgba(0,0,0,.10),0 2px 6px rgba(0,0,0,.05)}
.vt-nav{display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:20px;min-height:44px;padding:0}
.vt-brand{display:inline-flex;align-items:center;min-height:40px;text-decoration:none;flex:none}
.vt-liens{position:relative;display:flex;align-items:center;justify-self:center;gap:2px;padding:3px;border-radius:999px;background:color-mix(in srgb,var(--c-ink) 5%,transparent)}
.vt-nav-pill{position:absolute;top:3px;bottom:3px;left:0;border-radius:999px;background:var(--c-surface);box-shadow:0 1px 4px rgba(0,0,0,.09);opacity:0;pointer-events:none;transition:transform .26s var(--ease),width .26s var(--ease),opacity .18s ease;will-change:transform,width}
.vt-liens a{position:relative;z-index:1;display:inline-flex;align-items:center;min-height:32px;padding:0 14px;border-radius:999px;color:var(--c-ink-2);text-decoration:none;font-size:.84rem;font-weight:500;transition:color .18s ease,transform .12s ease}
.vt-liens a:hover,.vt-liens a.actif{color:var(--c-ink)}
.vt-liens a:active{transform:scale(.96)}
.vt-nav-actions{display:flex;align-items:center;gap:10px}
.vt-nav-actions a:not(.btn){display:inline-flex;align-items:center;min-height:34px;padding:0 12px;border-radius:999px;color:var(--c-ink-2);text-decoration:none;font-size:.84rem;font-weight:500;transition:color .18s ease,background-color .18s ease}
.vt-nav-actions a:not(.btn):hover{color:var(--c-ink);background:color-mix(in srgb,var(--c-ink) 6%,transparent)}
.vt-nav-actions .btn{border-radius:999px}
/* Menu mobile : capsule + tiroir flottant. */
.menu-toggle{display:none;align-items:center;justify-content:center;width:40px;height:40px;padding:0;border:1px solid var(--c-line);border-radius:999px;background:var(--c-surface);color:var(--c-ink);cursor:pointer;transition:background .15s ease,transform .1s ease-out}
.menu-toggle:hover{background:var(--c-surface-2)}
.menu-toggle:active{transform:scale(.95)}
.menu-toggle svg{width:18px;height:18px}
.vt-mobile-drawer{display:none;margin-top:8px;padding:12px 14px 14px;border-radius:20px;background:color-mix(in srgb,var(--c-surface) 94%,transparent);backdrop-filter:blur(22px) saturate(180%);-webkit-backdrop-filter:blur(22px) saturate(180%);border:1px solid var(--c-line);box-shadow:0 20px 48px rgba(0,0,0,.14);transform-origin:top right;opacity:0;transform:translateY(-8px) scale(.97);pointer-events:none;visibility:hidden;transition:opacity .2s var(--ease),transform .22s var(--ease),visibility 0s linear .22s}
.vt-mobile-drawer[data-open='true']{opacity:1;transform:translateY(0) scale(1);pointer-events:auto;visibility:visible;transition:opacity .2s var(--ease),transform .22s var(--ease),visibility 0s linear 0s}
.vt-mobile-drawer nav{display:grid;gap:2px}
.vt-mobile-drawer nav a{display:flex;align-items:center;min-height:44px;padding:0 12px;border-radius:12px;color:var(--c-ink-2);font-size:.94rem;font-weight:500;text-decoration:none}
.vt-mobile-drawer nav a:hover{background:var(--c-surface-2);color:var(--c-brand)}
.vt-mobile-actions{display:grid;gap:8px;margin-top:10px;padding-top:10px;border-top:var(--vt-hair)}
.vt-mobile-actions a{width:100%;justify-content:center;border-radius:999px}
.vt-liens a:focus-visible,.vt-nav-actions a:not(.btn):focus-visible,.vt-col a:focus-visible,.vt-pied-bas a:focus-visible,.fq summary:focus-visible,.menu-toggle:focus-visible,.gx-ouvrir:focus-visible,.gx-mini:focus-visible,.ph-i:focus-visible,.lb-fermer:focus-visible{outline:2px solid var(--c-brand);outline-offset:3px;color:var(--c-brand)}

/* ---------- Héro Apple Design (Photo portuaire + Verre dépoli interactif) ---------- */
.vt-hero-bande{position:relative;isolation:isolate;overflow:hidden;background:#0a1320;color:#f5f5f7}
.vt-hero-bande::before{content:"";position:absolute;inset:0;z-index:-2;background:
  linear-gradient(104deg,rgba(8,15,26,.80) 0%,rgba(8,15,26,.54) 46%,rgba(8,15,26,.18) 80%,rgba(8,15,26,.14) 100%),
  linear-gradient(180deg,rgba(8,15,26,.34) 0%,transparent 26%,rgba(8,15,26,.48) 100%),
  url("{{ asset('img/hero-port.jpg') }}") 62% center / cover no-repeat}
.vt-hero-bande::after{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;background:
  radial-gradient(560px 380px at 82% 24%,rgba(201,70,14,.16),transparent 72%),
  radial-gradient(460px 340px at 14% 86%,rgba(223,192,136,.09),transparent 72%)}
.vt-hero{position:relative;display:grid;grid-template-columns:1.05fr .95fr;gap:56px;align-items:center;padding:134px 0 88px}
.vt-eyebrow{display:flex;align-items:center;gap:10px;margin:0 0 20px;color:var(--c-muted);font-size:.78rem;font-weight:600;letter-spacing:.18em;text-transform:uppercase}
.vt-eyebrow::before{content:"";width:20px;height:1px;background:var(--c-brand)}
.vt h1{font-size:clamp(2.5rem,5.2vw,4.55rem);line-height:1.02;letter-spacing:-.04em;margin:0 0 22px;font-weight:700;color:#fff}
.vt h1 em{font-style:normal;color:#ff9c6e}
.vt-lead{font-size:1.1rem;line-height:1.58;color:rgba(245,245,247,.88);max-width:46ch;margin:0 0 28px}
.vt-actions{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px}
.vt-actions .btn{border-radius:999px;transition:transform 110ms ease-out,background-color .18s ease,border-color .18s ease}
.vt-actions .btn:active,.vt-suivi .btn:active,.vt-jalon-btn:active{transform:scale(.968)}
.vt-hero .btn-encre{background:rgba(255,255,255,.14);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1px solid rgba(255,255,255,.32);color:#fff}
.vt-hero .btn-encre:hover{background:rgba(255,255,255,.22);border-color:rgba(255,255,255,.5)}
.vt-preuves{display:flex;flex-wrap:wrap;gap:8px 22px;list-style:none;margin:0 0 28px;padding:0;color:rgba(245,245,247,.82);font-size:.84rem;font-weight:500}
.vt-preuves li{display:flex;align-items:center;gap:8px}
.vt-preuves li::before{content:"";width:5px;height:5px;border-radius:50%;background:#dfc088}
.vt-suivi{display:flex;align-items:center;gap:6px;max-width:440px;padding:5px 5px 5px 8px;border-radius:999px;background:rgba(10,19,32,.62);backdrop-filter:blur(18px) saturate(160%);-webkit-backdrop-filter:blur(18px) saturate(160%);border:1px solid rgba(255,255,255,.24);transition:border-color .18s ease,background-color .18s ease,box-shadow .18s ease}
.vt-suivi:focus-within{border-color:rgba(255,255,255,.56);background:rgba(10,19,32,.80);box-shadow:0 0 0 4px rgba(255,156,110,.16)}
.vt-suivi input{flex:1;min-width:0;padding:10px 14px;border:0;border-radius:999px;background:transparent;color:#fff;font:inherit;font-size:.92rem;text-transform:uppercase;letter-spacing:.05em}
.vt-suivi input::placeholder{text-transform:none;letter-spacing:0;color:rgba(245,245,247,.66)}
.vt-suivi input:focus-visible{outline:none}
.vt-suivi .btn{border-radius:999px;min-height:38px;padding:0 18px}
.vt-aide{font-size:.82rem;color:rgba(245,245,247,.74);margin:11px 0 0;max-width:44ch}

/* Carte dossier Apple Glass (9 jalons cliquables & barre scrubbable 1:1) */
.vt-carte{position:relative;margin:0;background:rgba(255,255,255,.92);backdrop-filter:blur(28px) saturate(180%);-webkit-backdrop-filter:blur(28px) saturate(180%);border:1px solid rgba(255,255,255,.82);border-radius:26px;padding:24px 24px 20px;color:var(--c-ink);box-shadow:0 32px 84px rgba(2,8,18,.44),inset 0 1px 0 rgba(255,255,255,.9);user-select:none}
.vt-carte-tete{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding-bottom:15px;border-bottom:var(--vt-hair)}
.vt-carte-tete small{display:block;font-size:.72rem;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--c-muted);margin-bottom:4px;font-variant-numeric:tabular-nums}
.vt-carte-tete strong{font-size:1.08rem;letter-spacing:-.015em;color:var(--c-ink)}
.vt-puce{display:inline-flex;align-items:center;gap:7px;padding:5px 11px;border-radius:999px;background:var(--c-rose-bg);color:var(--c-rose);font-size:.75rem;font-weight:600;white-space:nowrap}
.vt-puce::before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor}
.vt-jauge-track{position:relative;height:24px;display:flex;align-items:center;margin:12px 0 6px;cursor:grab;touch-action:none}
.vt-jauge-track:active{cursor:grabbing}
.vt-jauge{flex:1;height:5px;border-radius:999px;background:rgba(17,17,19,.08);overflow:hidden}
.vt-jauge i{display:block;height:100%;width:100%;background:linear-gradient(90deg,#0e2038 0%,var(--c-brand) 100%);border-radius:999px;transform-origin:left center;transform:scaleX(.667);will-change:transform}
.vt-jauge-poignee{position:absolute;top:50%;left:66.7%;width:16px;height:16px;border-radius:50%;background:#fff;border:2.5px solid var(--c-brand);box-shadow:0 2px 8px rgba(10,19,32,.22);transform:translate(-50%,-50%);pointer-events:none;will-change:left}
.vt-jalons{list-style:none;margin:4px 0 0;padding:0;display:grid;gap:2px}
.vt-jalons li{position:relative}
.vt-jalon-btn{width:100%;display:grid;grid-template-columns:20px 1fr;align-items:center;gap:10px;padding:6px 9px;border:0;border-radius:10px;background:transparent;color:var(--c-muted);font:inherit;font-size:.86rem;font-weight:500;text-align:left;cursor:pointer;transition:background-color .15s ease,color .15s ease,transform 100ms ease-out}
.vt-jalon-btn:hover{background:rgba(17,17,19,.045);color:var(--c-ink)}
.vt-jalon-num{width:20px;height:20px;border-radius:50%;display:grid;place-items:center;font-size:.68rem;font-weight:600;font-variant-numeric:tabular-nums;background:rgba(17,17,19,.06);color:var(--c-muted);transition:background-color .2s ease,color .2s ease,box-shadow .2s ease}
.vt-jalons li.fait .vt-jalon-btn{color:var(--c-ink-2)}
.vt-jalons li.fait .vt-jalon-num{background:rgba(14,124,120,.14);color:#0b6663}
.vt-jalons li.actuel .vt-jalon-btn{background:rgba(201,70,14,.09);color:var(--c-ink);font-weight:600}
.vt-jalons li.actuel .vt-jalon-num{background:var(--c-brand);color:#fff;box-shadow:0 0 0 3px rgba(201,70,14,.18)}
.vt-carte-pied{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:12px;padding-top:12px;border-top:var(--vt-hair);font-size:.78rem;color:var(--c-muted);font-variant-numeric:tabular-nums}
.vt-carte-pied strong{color:var(--c-ink);font-weight:600}
.vt-note{font-size:.78rem;color:var(--c-muted);margin:10px 0 0}

/* ---------- Bandeau de réassurance ---------- */
.vt-rassure{border-block:1px solid var(--c-line);padding:15px 0}
.vt-rassure ul{display:flex;flex-wrap:wrap;gap:10px 34px;list-style:none;margin:0;padding:0;color:var(--c-ink-2);font-size:.86rem}
.vt-rassure li{display:flex;align-items:center;gap:9px}
.vt-rassure li::before{content:"";width:5px;height:5px;border-radius:50%;background:var(--c-green)}

/* ---------- Sections ---------- */
.vt-section{padding:88px 0;border-top:var(--vt-hair)}
.vt-entete{display:grid;grid-template-columns:1fr auto;gap:24px;align-items:end;margin-bottom:38px}
.vt-entete h2{font-size:clamp(1.85rem,3.3vw,2.8rem);line-height:1.06;letter-spacing:-.035em;margin:0 0 14px;max-width:24ch}
.vt-intro{color:var(--c-muted);max-width:60ch;font-size:1.01rem;line-height:1.64;margin:0}
.vt-index{font-size:.78rem;letter-spacing:.16em;color:var(--c-muted);white-space:nowrap;padding-bottom:6px}
.vt-grille{display:grid;grid-template-columns:repeat(auto-fit,minmax(255px,1fr));gap:16px}
.vt-hero-eyebrow{display:inline-flex;align-items:center;gap:10px;margin:0 0 18px;padding:6px 13px;border-radius:999px;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.18);color:rgba(245,245,247,.92);font-size:.74rem;font-weight:600;letter-spacing:.12em;text-transform:uppercase}
.vt-hero-eyebrow::before{content:"";width:6px;height:6px;border-radius:50%;background:#ff9c6e;flex:none}
.vt-comp{display:grid;grid-template-columns:repeat(2,1fr);gap:16px;margin-bottom:22px}
.vt-comp-col{border-radius:var(--r-m);padding:24px 26px;border:1px solid var(--c-line);background:var(--c-surface-2)}
.vt-comp-col--apres{background:color-mix(in srgb,var(--c-brand-soft) 34%,var(--c-surface));border-color:color-mix(in srgb,var(--c-brand) 24%,var(--c-line));box-shadow:var(--ombre-fine)}
.vt-comp-titre{display:flex;align-items:center;gap:9px;margin:0 0 14px;font-size:.82rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--c-muted)}
.vt-comp-col--apres .vt-comp-titre{color:var(--c-brand-texte)}
.vt-comp ul{list-style:none;margin:0;padding:0;display:grid;gap:10px;font-size:.93rem;line-height:1.5;color:var(--c-ink-2)}
.vt-comp li{display:flex;gap:10px;align-items:flex-start}
.vt-comp li::before{content:"×";color:var(--c-rose);font-weight:700;line-height:1.4;flex:none}
.vt-comp-col--apres li::before{content:"✓";color:var(--c-green)}

.vt-c{position:relative;background:var(--c-surface);border:1px solid var(--c-line);border-radius:var(--r-m);padding:26px;box-shadow:var(--ombre-fine);transition:box-shadow .3s,transform .4s var(--ease)}
/* L'ombre portée reste animée au survol (paint, une seule fois, élément
   petit) : la remplacer par drop-shadow() ombrerait aussi le texte. */
.vt-c:hover{box-shadow:var(--ombre-relief);transform:translateY(-2px)}
.vt-c h3{margin:0 0 8px;font-size:1.05rem;letter-spacing:-.015em}
.vt-c p{margin:0;color:var(--c-ink-2);line-height:1.58;font-size:.94rem}
.vt-n{display:block;font-size:.78rem;font-weight:600;letter-spacing:.16em;color:var(--c-brand-texte);margin-bottom:14px}

/* ---------- Une journée avec Jalon ---------- */
.jour{display:grid;margin-top:4px}
.jour article{display:grid;grid-template-columns:.46fr .54fr;gap:48px;align-items:center;padding:44px 0;border-top:var(--vt-hair)}
.jour article:last-child{border-bottom:var(--vt-hair)}
.jour article:nth-child(even){grid-template-columns:.54fr .46fr}
.jour article:nth-child(even) .jour-texte{order:2}
.jour-heure{display:flex;align-items:center;gap:10px;font-size:.78rem;letter-spacing:.16em;text-transform:uppercase;color:var(--c-muted);margin:0 0 14px}
.jour-heure b{color:var(--c-brand-texte);font-weight:600}
.jour h3{margin:0 0 10px;font-size:clamp(1.24rem,2.2vw,1.7rem);letter-spacing:-.028em;line-height:1.15}
.jour p{margin:0;color:var(--c-ink-2);line-height:1.6;font-size:.96rem;max-width:44ch}
.jour-carte{background:var(--c-surface);border:1px solid var(--c-line);border-radius:var(--r-m);padding:18px 20px;box-shadow:var(--ombre-fine)}
.jour-carte .tete{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:12px;border-bottom:var(--vt-hair);font-size:.78rem;color:var(--c-muted)}
.jour-carte .tete strong{color:var(--c-ink);font-size:.9rem;font-weight:600}
.jour-lignes{list-style:none;margin:12px 0 0;padding:0;display:grid;gap:9px;font-size:.86rem;color:var(--c-ink-2)}
.jour-lignes li{display:flex;align-items:center;gap:10px}
.jour-lignes .pt{width:6px;height:6px;border-radius:50%;background:var(--c-brand);flex:none}
.jour-lignes .pt--ok{background:var(--c-green)}
.jour-lignes .pt--vide{background:var(--c-line-fort)}
.jour-lignes .fin{margin-left:auto;color:var(--c-muted);font-size:.8rem;white-space:nowrap}
.jour-bas{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:12px;padding-top:12px;border-top:var(--vt-hair);font-size:.8rem;color:var(--c-muted)}

/* ---------- Galerie épinglée ---------- */
.gx{display:grid;grid-template-columns:1.12fr .88fr;gap:52px;align-items:start}
.gx-visuel{position:sticky;top:92px}
.gx-cadre{border:1px solid var(--c-line);border-radius:18px;background:var(--c-surface);overflow:hidden;box-shadow:var(--ombre-pose)}
.sh-b{display:flex;align-items:center;gap:6px;padding:9px 14px;border-bottom:var(--vt-hair);background:var(--c-surface-2)}
.sh-b i{width:9px;height:9px;border-radius:50%;background:var(--c-line-fort)}
.gx-ouvrir{display:block;width:100%;padding:0;border:0;background:var(--c-surface-2);cursor:zoom-in}
.gx-images{position:relative;display:block;aspect-ratio:16 / 11;background:var(--c-surface-2)}
.gx-img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:top;opacity:0;transition:opacity .45s var(--ease)}
.gx-img.actif{opacity:1}
.gx-pied{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 15px;border-top:var(--vt-hair);color:var(--c-muted);font-size:.78rem}
.gx-compteur{font-variant-numeric:tabular-nums;letter-spacing:.1em}
.gx-compteur b{color:var(--c-brand-texte);font-weight:600}
.gx-texte{list-style:none;margin:0;padding:0}
.gx-texte > li{min-height:54vh;display:flex;flex-direction:column;justify-content:center;padding:20px 0;opacity:.7;transition:opacity .45s var(--ease)}
.gx-texte > li.actif{opacity:1}
/* À .7, un gris clair passerait sous 4,5:1 : le texte inactif s'assombrit. */
.gx-texte > li:not(.actif) p,.gx-texte > li:not(.actif) ul,.gx-texte > li:not(.actif) .vt-eyebrow{color:var(--c-ink)}
.gx-texte h3{font-size:clamp(1.3rem,2.2vw,1.75rem);letter-spacing:-.028em;line-height:1.16;margin:0 0 12px}
.gx-texte p{color:var(--c-ink-2);line-height:1.6;margin:0;font-size:.95rem}
.gx-texte ul{margin:14px 0 0;padding:0;list-style:none;color:var(--c-muted);font-size:.88rem;line-height:1.6}
.gx-texte li li{display:flex;gap:10px;padding:4px 0;min-height:0;opacity:1}
.gx-texte li li::before{content:"";flex:none;width:5px;height:5px;margin-top:.55em;border-radius:50%;background:var(--c-brand);opacity:.65}
.gx-mini{display:none}
.ph{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:30px;align-items:start;margin-top:26px}
.ph figure{margin:0;text-align:center}
.ph-i{border:1px solid var(--c-line);border-radius:24px;overflow:hidden;box-shadow:var(--ombre-pose);max-width:240px;margin:0 auto 14px;background:var(--c-surface)}
.ph-i img{display:block;width:100%;height:auto}
.ph figcaption{color:var(--c-muted);font-size:.86rem;line-height:1.55;max-width:30ch;margin:0 auto}
.ph figcaption b{display:block;color:var(--c-ink);font-size:.93rem;margin-bottom:3px}
.lb{width:100%;max-width:100%;height:100%;max-height:100%;margin:0;padding:32px;border:0;background:transparent;overflow:auto;cursor:zoom-out}
.lb::backdrop{background:rgba(20,17,14,.88)}
.lb[open]{animation:fondu .25s}
.lb img{display:block;max-width:min(1240px,100%);margin:0 auto;border-radius:12px;height:auto;box-shadow:var(--ombre-pose);cursor:default}
.lb-fermer{position:fixed;top:16px;right:16px;z-index:1;display:inline-flex;align-items:center;min-height:44px;padding:0 18px;border:1px solid var(--c-line-fort);border-radius:999px;background:var(--c-surface);color:var(--c-ink);font:inherit;font-size:.9rem;font-weight:600;cursor:pointer}
.lb-fermer:hover{background:var(--c-surface-2)}

/* ---------- Prévu ---------- */
.pv{display:flex;flex-wrap:wrap;gap:10px}
.pv span{padding:9px 15px;border:1px dashed var(--c-line-fort);border-radius:999px;color:var(--c-ink-2);font-size:.87rem;font-weight:500;background:color-mix(in srgb,var(--c-surface) 60%,transparent)}

/* ---------- Modules ---------- */
.mod{display:grid;grid-template-columns:repeat(3,1fr);gap:38px}
.mod-famille h3{margin:0 0 4px;font-size:.78rem;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--c-brand-texte)}
.mod-famille > p{margin:0 0 14px;color:var(--c-muted);font-size:.86rem}
.mod ul{list-style:none;margin:0;padding:0}
.mod li{padding:15px 0;border-top:var(--vt-hair)}
.mod b{display:block;font-weight:600;font-size:.95rem;letter-spacing:-.01em;margin-bottom:3px}
.mod span{display:block;color:var(--c-muted);font-size:.87rem;line-height:1.5}

/* ---------- Sécurité ---------- */
.secu{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:22px;border-top:var(--vt-hair);padding-top:26px}
.secu b{display:block;font-size:.93rem;margin-bottom:5px}
.secu p{margin:0;color:var(--c-muted);font-size:.86rem;line-height:1.55}
.secu-lien{margin:18px 0 0;font-size:.88rem}

/* ---------- Offres ---------- */
.offres{display:grid;grid-template-columns:repeat(2,1fr);gap:16px}
.offre{display:flex;flex-direction:column;gap:18px;padding:30px;background:var(--c-surface);border:1px solid var(--c-line);border-radius:18px;box-shadow:var(--ombre-fine)}
.offre--agence{background:color-mix(in srgb,var(--c-brand-soft) 42%,var(--c-surface));border-color:color-mix(in srgb,var(--c-brand) 18%,var(--c-line))}
.offre h3{margin:0;font-size:1.2rem;letter-spacing:-.02em}
.offre .pour{margin:-8px 0 0;color:var(--c-muted);font-size:.9rem}
.offre ul{list-style:none;margin:0;padding:0;display:grid;gap:9px;color:var(--c-ink-2);font-size:.92rem}
.offre li{display:flex;gap:10px}
.offre li::before{content:"✓";color:var(--c-brand);font-weight:700;line-height:1.4}
.offre .cta{margin-top:auto}
.offre .cta-lien{margin:10px 0 0;font-size:.85rem}
.offre .cta-lien a{color:var(--c-brand-texte);text-decoration:underline;text-underline-offset:2px}
.offre-note{margin:16px 0 0;color:var(--c-muted);font-size:.85rem}

/* ---------- Chiffres ---------- */
.chiffres{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;border-top:var(--vt-hair);padding-top:26px}
.chiffres strong{display:block;font-size:2rem;letter-spacing:-.045em;color:var(--c-brand);font-variant-numeric:tabular-nums;line-height:1}
.chiffres span{display:block;margin-top:6px;color:var(--c-muted);font-size:.85rem}
.mod + .chiffres{margin-top:44px}

/* ---------- Pionniers ---------- */
.pionniers{display:grid;grid-template-columns:repeat(3,1fr);gap:26px;border-top:var(--vt-hair);padding-top:26px}
.pionniers i{display:block;font-style:normal;font-size:.78rem;font-weight:600;letter-spacing:.16em;color:var(--c-brand-texte);margin-bottom:9px}
.pionniers b{display:block;font-size:.98rem;margin-bottom:6px}
.pionniers p{margin:0;color:var(--c-muted);font-size:.88rem;line-height:1.55}

/* ---------- Bandeau CTA ---------- */
.bande-cta{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;padding:24px 28px;border:1px solid var(--c-line);border-radius:var(--r-m);background:var(--c-surface);box-shadow:var(--ombre-fine);margin-top:44px}
.bande-cta p{margin:0;font-weight:600;letter-spacing:-.015em}
.bande-cta small{display:block;color:var(--c-muted);font-weight:400;font-size:.85rem;margin-top:3px}

/* ---------- FAQ ---------- */
.fq{max-width:880px}
.fq details{border-top:var(--vt-hair);padding:19px 0}
.fq details:last-of-type{border-bottom:var(--vt-hair)}
.fq summary{cursor:pointer;font-weight:600;font-size:.98rem;list-style:none;display:flex;justify-content:space-between;gap:20px;align-items:center}
.fq summary::-webkit-details-marker{display:none}
.fq summary::after{content:"+";color:var(--c-brand);font-size:1.3rem;line-height:1;transition:transform .3s}
.fq details[open] summary::after{transform:rotate(45deg)}
.fq p{color:var(--c-ink-2);line-height:1.62;max-width:74ch;margin:13px 0 0;font-size:.94rem}

/* ---------- Vie discrète : carte du héro, rail, caméo ---------- */
.vt-puce{position:relative}
/* Souffle sur un pseudo-élément : box-shadow est peint une fois dans le calque,
   seuls opacity et transform (compositeur) varient à chaque image. */
.vt-puce::after{content:"";position:absolute;inset:0;border-radius:inherit;box-shadow:0 0 0 6px var(--c-brand-soft);opacity:0;transform:scale(.92);pointer-events:none;animation:puceSouffle 5s ease-in-out 3}
@keyframes puceSouffle{
  0%,100%{opacity:0;transform:scale(.92)}
  50%{opacity:.85;transform:scale(1.04)}
}
.vt-jalons{transition:opacity .22s linear}
.vt-jalons.retour{opacity:.4}
.vt-jalons li.actuel::after{content:"";position:absolute;left:0;top:50%;width:13px;height:13px;margin-top:-6.5px;border-radius:50%;border:1.5px solid var(--c-brand);opacity:0;pointer-events:none;animation:jalonSouffle 3.2s ease-in-out 3}
@keyframes jalonSouffle{
  0%{opacity:0;transform:scale(.6)}
  30%{opacity:.75}
  100%{opacity:0;transform:scale(1.9)}
}
/* Echelle plutôt que width : scaleX ne touche pas la mise en page. */
.vt-jauge i{display:block;height:100%;width:100%;background:var(--c-brand);border-radius:3px;transform:scaleX(.55);transform-origin:left center;transition:transform .7s var(--ease)}

.rail{margin:0 0 10px;padding:22px 0 6px;border-top:var(--vt-hair)}
.rail-scene{position:relative;height:64px}
.rail-voie{position:absolute;left:0;right:0;top:22px;height:1px;background:var(--c-line)}
/* La piste fait 100 % de la scène : son translateX en % vaut donc un % de la scène,
   et le déplacement est intégralement confié au compositeur (aucun layout). */
.rail-piste{position:absolute;top:22px;left:0;width:100%;height:0;animation:railTrajet 10s var(--ease) 3 both}
.rail-etape{position:absolute;top:36px;left:var(--x);transform:translateX(-50%);color:var(--c-muted);font-size:.78rem;letter-spacing:.14em;text-transform:uppercase;white-space:nowrap}
.rail-point{position:absolute;top:-14px;left:50%;width:9px;height:9px;border-radius:50%;background:var(--c-surface);border:1px solid var(--c-line-fort);transform:translate(-50%,-50%)}
.rail-point::after{content:"";position:absolute;inset:-5px;border-radius:50%;border:1px solid var(--c-brand);opacity:0;animation:railPulse 10s linear 3;animation-delay:var(--d,0s)}
@keyframes railPulse{
  0%{opacity:0;transform:scale(.6)}
  6%{opacity:.55;transform:scale(1)}
  22%{opacity:0;transform:scale(1.7)}
  100%{opacity:0;transform:scale(1.7)}
}
.rail-conteneur{position:absolute;top:-11px;left:0;width:46px;height:22px;border-radius:4px;background:var(--c-brand);box-shadow:var(--ombre-fine);transform:translateX(-50%)}
.rail-conteneur::before{content:"";position:absolute;inset:4px 9px;border-left:2px solid rgba(255,255,255,.5);border-right:2px solid rgba(255,255,255,.5)}
@keyframes railTrajet{
  0%,8%{transform:translateX(6%)}
  26%,34%{transform:translateX(34%)}
  56%,64%{transform:translateX(63%)}
  86%,100%{transform:translateX(92%)}
}

.cameo{width:228px;max-width:40vw;color:var(--c-ink-2);opacity:.9}
.cameo svg{display:block;width:100%;height:auto}
.cameo .trait{fill:none;stroke:currentColor;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}
.cameo .sol{stroke:currentColor;stroke-width:1;opacity:.25}
.cameo .accent{fill:none;stroke:var(--c-brand);stroke-width:1.6}
.cameo .accent-fin{fill:none;stroke:var(--c-brand);stroke-width:1.2;stroke-linecap:round}

/* ---------- Appel final ---------- */
/* Terminal de conteneurs en fond, voilé pour que le texte reste lisible. */
.vt-final{position:relative;overflow:hidden;margin:0 auto 8px;padding:72px 40px;text-align:center;border-radius:26px;color:var(--c-page);box-shadow:var(--ombre-pose);background:linear-gradient(rgba(26,25,23,.88),rgba(26,25,23,.94)),url('{{ asset('img/cta-conteneurs.webp') }}') center/cover no-repeat var(--c-ink)}
.vt-final::before{content:"";position:absolute;inset:-40% -10% auto;height:520px;background:radial-gradient(50% 60% at 50% 0%,color-mix(in srgb,var(--c-brand) 46%,transparent),transparent 72%);opacity:.35;pointer-events:none}
.vt-final h2{position:relative;margin:0 auto 14px;max-width:20ch;color:var(--c-page);font-size:clamp(1.8rem,3.5vw,2.6rem);letter-spacing:-.035em;line-height:1.08}
.vt-final p{position:relative;margin:0 auto 28px;max-width:46ch;opacity:.84}
.vt-final .vt-actions{position:relative;justify-content:center;margin:0}
.vt-final .btn-encre{background:rgba(255,255,255,.14);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1px solid rgba(255,255,255,.32);color:#fff}
.vt-final .btn-encre:hover{background:rgba(255,255,255,.22);border-color:rgba(255,255,255,.5)}

/* ---------- Pied de page ---------- */
.vt-pied{border-top:var(--vt-hair);margin-top:60px;background:color-mix(in srgb,var(--c-surface-2) 55%,var(--c-page))}
.vt-pied-haut{display:grid;grid-template-columns:1.5fr repeat(3,.85fr);gap:40px;padding:54px 0 42px}
.vt-marque p{margin:16px 0 0;color:var(--c-ink-2);font-size:.91rem;line-height:1.6;max-width:32ch}
.vt-marque .lieu{display:inline-flex;align-items:center;gap:8px;margin-top:16px;color:var(--c-muted);font-size:.79rem}
.vt-marque .lieu::before{content:"";width:5px;height:5px;border-radius:50%;background:var(--c-brand)}
.vt-col h3{margin:0 0 6px;font-size:.78rem;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--c-muted)}
.vt-col ul{list-style:none;margin:0;padding:0}
.vt-col li{margin:0}
.vt-col a{display:inline-flex;align-items:center;min-height:44px;color:var(--c-ink-2);text-decoration:none;font-size:.89rem}
.vt-col a:hover{color:var(--c-brand)}
.vt-pied-bas{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:17px 0 21px;border-top:var(--vt-hair);color:var(--c-muted);font-size:.81rem}
.vt-pied-bas a{display:inline-flex;align-items:center;min-height:44px;color:var(--c-muted);text-decoration:none}
.vt-pied-bas a:hover{color:var(--c-brand)}
.vt-pied-bas .droits{color:var(--c-ink-2);font-weight:500}

/* ---------- Responsive ---------- */
@media (max-width:980px){
  .vt-barre-wrap{padding:10px 14px 0}
  .vt-barre{border-radius:20px;padding:6px 10px 6px 16px;background:color-mix(in srgb,var(--c-surface) 94%,transparent)}
  .vt-barre.defile{background:var(--c-surface)}
  .vt-hero{grid-template-columns:1fr;gap:34px;padding:112px 0 60px}
  .vt-nav{grid-template-columns:1fr auto;gap:12px}
  .vt-liens{display:none}
  .menu-toggle{display:inline-flex}
  .vt-mobile-drawer{display:block}
  .jour article,.jour article:nth-child(even){grid-template-columns:1fr;gap:20px;padding:32px 0}
  .jour article:nth-child(even) .jour-texte{order:0}
  .gx{grid-template-columns:1fr;gap:0}
  .gx-visuel{display:none}
  .gx-texte > li{min-height:0;opacity:1;padding:26px 0;border-top:var(--vt-hair)}
  .gx-texte > li:first-child{border-top:0;padding-top:0}
  .gx-mini{display:block;width:100%;padding:0;border:1px solid var(--c-line);border-radius:14px;overflow:hidden;background:var(--c-surface);box-shadow:var(--ombre-fine);margin-bottom:18px;cursor:zoom-in}
  .gx-mini img{display:block;width:100%;height:auto;max-height:340px;object-fit:cover;object-position:top}
  .mod{grid-template-columns:1fr;gap:26px}
  .secu,.chiffres{grid-template-columns:repeat(2,1fr);gap:18px}
  .pionniers{grid-template-columns:1fr;gap:18px}
  .offres,.vt-comp{grid-template-columns:1fr}
  .vt-entete{grid-template-columns:1fr}
  .vt-index{display:none}
  .cameo{display:none}
  .rail-etape{letter-spacing:.06em}
  .vt-pied-haut{grid-template-columns:1fr 1fr;gap:30px;padding:38px 0 30px}
  .vt-marque{grid-column:1/-1}
  .vt-section{padding:54px 0}
  .vt-final{padding:50px 24px}
}
@media (max-width:560px){
  .vt-pied-haut{grid-template-columns:1fr}
  .vt-nav-actions{gap:8px}
  .vt-nav-login{display:none!important}
  .vt-nav-actions a:not(.btn){font-size:.84rem}
  .vt-rassure ul{gap:8px 20px;font-size:.82rem}
}
</style>
</head>
<body id="haut">
@php
    // La vitrine ne doit jamais renvoyer d'erreur 500 : un lien vers une route
    // absente n'est simplement pas rendu.
    $url = static fn (string $nom): ?string => \Illuminate\Support\Facades\Route::has($nom) ? route($nom) : null;
    $urlConnexion = $url('connexion');
    $urlInscription = $url('inscription');
    $urlSuivi = $url('suivi');
    $urlConditions = $url('conditions');

    // Canal de contact : WhatsApp si un numéro est configuré, sinon e-mail.
    // Sans aucun des deux, aucun bouton de contact n'est rendu (jamais de
    // mailto vers un domaine non configuré).
    $contactEmail = trim((string) config('app.contact_email'));
    $whatsapp = preg_replace('/\D/', '', (string) config('app.whatsapp'));
    $demoExterne = $whatsapp !== '';
    $lienDemo = $demoExterne
        ? 'https://wa.me/'.$whatsapp.'?text='.rawurlencode('Bonjour, je souhaite une démonstration de Jalon pour mon agence.')
        : ($contactEmail !== '' ? 'mailto:'.$contactEmail.'?subject='.rawurlencode('Demande de démonstration Jalon') : null);
    $lienContact = $contactEmail !== '' ? 'mailto:'.$contactEmail : null;

    // Démonstration : le formulaire de demande de créneau est le canal principal.
    $urlDemo = $url('demo');

    // Demande d'espace agence : le formulaire d'inscription, onglet agence.
    $urlInscriptionAgence = $urlInscription ? route('inscription', ['vous' => 'agence']) : null;

    // « Parler à Samuel » : WhatsApp s'il est configuré, sinon le formulaire.
    $urlParler = $lienDemo ?? $urlDemo;

    // Ancres de navigation, partagées par la barre et le menu mobile.
    $liens = [
        'solution' => 'La solution',
        'journee' => 'Une journée',
        'apercu' => 'Aperçu',
        'modules' => 'Modules',
        'offres' => 'Offres',
        'faq' => 'FAQ',
    ];

    // La mention « Connexion chiffrée » n'est affichée que si c'est vrai.
    $connexionChiffree = request()->isSecure() || config('app.env') === 'production';
@endphp

<a class="saut" href="#solution">Aller au contenu</a>

<div class="vt-barre-wrap">
  <header class="vt-barre" id="barre">
    <div class="vt-nav">
      <a href="{{ url('/') }}" class="vt-brand" aria-label="Jalon, accueil"><x-logo :hauteur="26" /></a>
      <nav class="vt-liens" aria-label="Navigation principale" id="vtNavDesktop">
        <span class="vt-nav-pill" id="vtNavPill" aria-hidden="true"></span>
        @foreach ($liens as $ancre => $libelle)<a href="#{{ $ancre }}" data-nav-ancre="{{ $ancre }}">{{ $libelle }}</a>@endforeach
      </nav>
      <div class="vt-nav-actions">
        @if ($urlConnexion)<a href="{{ $urlConnexion }}" class="vt-nav-login">Connexion</a>@endif
        @if ($urlInscription)<x-bouton :href="$urlInscription" taille="petit">Créer mon espace</x-bouton>@endif
        <button type="button" class="menu-toggle" id="menuToggle" aria-expanded="false" aria-controls="mobileDrawer" aria-label="Ouvrir le menu">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <line x1="4" y1="7" x2="20" y2="7"/>
            <line x1="4" y1="12" x2="20" y2="12"/>
            <line x1="4" y1="17" x2="20" y2="17"/>
          </svg>
        </button>
      </div>
    </div>
  </header>

  <div class="vt-mobile-drawer" id="mobileDrawer" data-open="false" aria-hidden="true">
    <nav aria-label="Navigation mobile">
      @foreach ($liens as $ancre => $libelle)<a href="#{{ $ancre }}">{{ $libelle }}</a>@endforeach
    </nav>
    @if ($urlConnexion || $urlInscription)
    <div class="vt-mobile-actions">
      @if ($urlConnexion)<a href="{{ $urlConnexion }}" class="btn btn-encre">Connexion</a>@endif
      @if ($urlInscription)<x-bouton :href="$urlInscription" taille="petit">Créer mon espace</x-bouton>@endif
    </div>
    @endif
  </div>
</div>

<main>
<section class="vt-hero-bande">
<div class="vt vt-hero">
<div>
  <h1>
<span class="ln"><span style="--i:0">Chaque dossier</span></span>
<span class="ln"><span style="--i:1">et toute l’équipe</span></span>
<span class="ln"><span style="--i:2"><em>sur le même cap.</em></span></span>
</h1>
<p class="vt-lead" data-r style="--d:4">Jalon rassemble l’avancement, les échéances, les documents et les coûts. Chacun dans l’équipe retrouve les informations utiles à son rôle, et vos clients suivent leur dossier par code.</p>
<div class="vt-actions" data-r style="--d:5">
@if ($urlInscription)<x-bouton :href="$urlInscription">Créer mon espace solo</x-bouton>@endif
@if ($urlDemo)<a href="{{ $urlDemo }}" class="btn btn-encre">Voir Jalon pour mon agence</a>@endif
</div>
<ul class="vt-preuves" data-r style="--d:5">
<li>Franchise suivie conteneur par conteneur</li>
<li>Code client, sans compte</li>
<li>Débours et marge par dossier</li>
<li>Solo ou équipe avec rôles</li>
</ul>
@if ($urlSuivi)
<form class="vt-suivi" method="GET" action="{{ $urlSuivi }}" data-r style="--d:6">
<input type="text" name="code" placeholder="Code de suivi (ex : JLK-4821)" aria-label="Code de suivi du dossier" autocomplete="off">
<button type="submit" class="btn btn-primaire">Suivre</button>
</form>
@endif
<p class="vt-aide" data-r style="--d:6">Importateur ? Entrez le code remis par votre transitaire, sans compte.</p>
</div>

<figure class="vt-carte" data-r style="--d:3" aria-label="Exemple interactif de suivi d’un dossier">
<figcaption class="sr-only">Exemple interactif de suivi d’un dossier, données fictives</figcaption>
<div class="vt-carte-tete">
<div><small>Dossier JL-2027-0031</small><strong>Société Adjo Import</strong></div>
<span class="vt-puce">Franchise : J-2</span>
</div>
<div class="vt-jauge-track" id="carteJaugeTrack" role="slider" aria-label="Progression des jalons" aria-valuemin="1" aria-valuemax="9" aria-valuenow="6" tabindex="0">
  <span class="vt-jauge" aria-hidden="true"><i id="carteJauge"></i></span>
  <span class="vt-jauge-poignee" id="cartePoignee" aria-hidden="true"></span>
</div>
<ol class="vt-jalons" id="carteJalons">
@php
  $heroJalons = ['Dossier créé','Documents reçus','ECTN / BESC','Manifeste déposé','Déclaration soumise','Contrôle douanier','Droits acquittés','Bon à enlever (BAE)','Livré et vide restitué'];
@endphp
@foreach ($heroJalons as $i => $jLibelle)
<li class="@if ($i < 5) fait @elseif ($i === 5) actuel @endif" @if ($i === 5) aria-current="step" @endif>
  <button type="button" class="vt-jalon-btn" data-jalon-index="{{ $i }}">
    <span class="vt-jalon-num">{{ $i + 1 }}</span>
    <span>{{ $jLibelle }}<span class="sr-only">@if ($i < 5) (terminé)@elseif ($i === 5) (en cours)@endif</span></span>
  </button>
</li>
@endforeach
</ol>
<div class="vt-carte-pied"><strong id="carteEtape">Étape 6 sur 9</strong><span>Glissez ou cliquez un jalon</span></div>
<p class="vt-note">Exemple d’illustration, données fictives.</p>
</figure>
</div>
</section>

<div class="vt-rassure"><div class="vt">
<ul>
@if ($connexionChiffree)<li>Connexion chiffrée</li>@endif
<li>Données isolées par agence</li>
<li>Documents en stockage privé</li>
<li>Prêt en trois étapes</li>
</ul>
</div></div>

<section class="vt vt-section" id="solution">
<div class="vt-entete">
<div>
<p class="vt-eyebrow" data-r>Avant / Après Jalon</p>
<h2 data-r>Les échéances sous les yeux. La marge aussi.</h2>
<p class="vt-intro" data-r>Jalon rassemble le suivi et la gestion de vos dossiers autour de GUCE, SEGUCE et SYDONIA. Vous savez ce qui avance, ce qui bloque et ce que chaque dossier rapporte.</p>
</div>
<span class="vt-index">01 / 07</span>
</div>
<div class="vt-comp">
<div class="vt-comp-col" data-r>
<p class="vt-comp-titre">Quand le suivi est dispersé</p>
<ul>
<li>Un bon à enlever oublié ou suivi trop tard entraîne des frais de surestarie évitables.</li>
<li>Vos importateurs appellent et relancent sur WhatsApp pour savoir où en est leur conteneur.</li>
<li>Les débours, reçus et pièces restent dispersés entre cahiers, messages et tableurs.</li>
<li>Difficile de connaître la marge nette réelle dossier par dossier avant la fin du mois.</li>
</ul>
</div>
<div class="vt-comp-col vt-comp-col--apres" data-r style="--d:1">
<p class="vt-comp-titre">Avec Jalon · Le prochain pas est visible</p>
<ul>
<li>Compteur de franchise dès le bon à enlever avec alertes automatiques.</li>
<li>Un code de suivi public (sans compte) : le client consulte l'avancement tout seul.</li>
<li>Dossiers, conteneurs, pièces exigées par régime, coûts et factures PDF sur une même fiche.</li>
<li>Marge calculée en direct (facturé − coûts saisis) et équipe structurée par rôle.</li>
</ul>
</div>
</div>
<div class="vt-grille">
<article class="vt-c" data-r><span class="vt-n">Échéances visibles</span><h3>Alertes de franchise</h3><p>Suivez la fin de franchise conteneur par conteneur dès le bon à enlever et repérez les échéances qui demandent votre attention.</p></article>
<article class="vt-c" data-r style="--d:1"><span class="vt-n">Client informé</span><h3>Suivi par simple code</h3><p>L’importateur consulte les jalons franchis sans créer de compte. Vos informations financières restent privées.</p></article>
<article class="vt-c" data-r style="--d:2"><span class="vt-n">Marge lisible</span><h3>Coûts et factures liés</h3><p>Enregistrez les débours, facturez avec paiements partiels et voyez la marge calculée à partir des montants saisis.</p></article>
</div>
</section>

<section class="vt vt-section" id="journee">
<div class="vt-entete">
<div>
<p class="vt-eyebrow" data-r>Une journée avec Jalon</p>
<h2 data-r>Du premier document à la livraison, rien ne se perd.</h2>
<p class="vt-intro" data-r>Voici comment un dossier avance dans Jalon, de son ouverture jusqu’à la facture, et ce que votre client peut suivre de son côté.</p>
</div>
<span class="vt-index">02 / 07</span>
</div>

<div class="rail" data-r aria-hidden="true">
<div class="rail-scene">
<span class="rail-voie"></span>
<span class="rail-piste"><span class="rail-conteneur"></span></span>
<span class="rail-etape" style="--x:6%;--d:0s"><i class="rail-point"></i>Port</span>
<span class="rail-etape" style="--x:34%;--d:2.4s"><i class="rail-point"></i>Douane</span>
<span class="rail-etape" style="--x:63%;--d:4.8s"><i class="rail-point"></i>Droits</span>
<span class="rail-etape" style="--x:92%;--d:7.2s"><i class="rail-point"></i>Livraison</span>
</div>
</div>

<div class="jour">
<article>
<div class="jour-texte" data-r>
<p class="jour-heure"><b>07:40</b> · Le matin</p>
<h3>Le dossier est ouvert.</h3>
<p>Référence et code de suivi générés, pièces attendues listées selon le régime douanier. Le client reçoit son code, sans créer de compte.</p>
</div>
<div class="jour-carte" data-r style="--d:1">
<div class="tete"><strong>JL-2027-0031</strong><span>Régime : consommation</span></div>
<ul class="jour-lignes">
<li><span class="pt pt--ok"></span>Facture commerciale<span class="fin">reçue</span></li>
<li><span class="pt pt--ok"></span>Packing list<span class="fin">reçue</span></li>
<li><span class="pt pt--vide"></span>B/L<span class="fin">attendu</span></li>
</ul>
<div class="jour-bas"><span>3 conteneurs</span><span>Code : JLK-4821</span></div>
<p class="vt-note">Exemple d’illustration, données fictives.</p>
</div>
</article>

<article>
<div class="jour-texte" data-r>
<p class="jour-heure"><b>10:20</b> · La matinée</p>
<h3>Les documents sont validés.</h3>
<p>Chaque pièce est cochée par l’équipe. Le client ne voit que ce que vous choisissez de partager, et le téléchargement passe par un contrôle des droits.</p>
</div>
<div class="jour-carte" data-r style="--d:1">
<div class="tete"><strong>Documents</strong><span>4 sur 5 validés</span></div>
<ul class="jour-lignes">
<li><span class="pt pt--ok"></span>ECTN / BESC<span class="fin">validé</span></li>
<li><span class="pt pt--ok"></span>Manifeste<span class="fin">validé</span></li>
<li><span class="pt pt--vide"></span>Certificat d’origine<span class="fin">à fournir</span></li>
</ul>
<div class="jour-bas"><span>Partagé au client</span><span>3 pièces</span></div>
<p class="vt-note">Exemple d’illustration, données fictives.</p>
</div>
</article>

<article>
<div class="jour-texte" data-r>
<p class="jour-heure"><b>14:30</b> · L’après-midi</p>
<h3>L’inspection est datée.</h3>
<p>Le passage de jalon se fait en un clic, avec sa condition remplie et son commentaire. La franchise de chaque conteneur est recalculée au même moment.</p>
</div>
<div class="jour-carte" data-r style="--d:1">
<div class="tete"><strong>Jalon 6 · Contrôle douanier</strong><span>Validé à 14:31</span></div>
<ul class="jour-lignes">
<li><span class="pt pt--ok"></span>Déclaration soumise<span class="fin">hier</span></li>
<li><span class="pt pt--ok"></span>Contrôle douanier<span class="fin">aujourd’hui</span></li>
<li><span class="pt pt--vide"></span>Droits acquittés<span class="fin">à venir</span></li>
</ul>
<div class="jour-bas"><span>Franchise conteneur</span><span>J-2</span></div>
<p class="vt-note">Exemple d’illustration, données fictives.</p>
</div>
</article>

<article>
<div class="jour-texte" data-r>
<p class="jour-heure"><b>17:15</b> · La fin de journée</p>
<h3>Le bon à enlever est signé.</h3>
<p>La facture part avec ses lignes et ses acomptes. Le client suit l’avancement depuis son code et retrouve ses documents au même endroit.</p>
</div>
<div class="jour-carte" data-r style="--d:1">
<div class="tete"><strong>Facture FA-2027-0142</strong><span>Partiellement payée</span></div>
<ul class="jour-lignes">
<li><span class="pt pt--ok"></span>Honoraires<span class="fin">185 000 F</span></li>
<li><span class="pt pt--ok"></span>Frais portuaires<span class="fin">92 500 F</span></li>
<li><span class="pt pt--ok"></span>Acompte reçu<span class="fin">-100 000 F</span></li>
</ul>
<div class="jour-bas"><span>Solde à venir</span><span>177 500 F</span></div>
<p class="vt-note">Exemple d’illustration, données fictives.</p>
</div>
</article>
</div>

@if ($urlDemo)
<div class="bande-cta" data-r>
<p>Voyez Jalon avec le parcours de votre agence.<small>En 20 minutes, identifiez comment le paramétrer pour votre équipe.</small></p>
<a href="{{ $urlDemo }}" class="btn btn-encre btn-petit">Réserver ma démo agence</a>
</div>
@endif
</section>

@php
    $ecrans = [
        ['tableau-de-bord','Pilotage','Votre agence d’un coup d’œil','Chiffre d’affaires, volume de dossiers, marge, prochaines échéances et alertes importantes : l’essentiel de la journée sur un seul écran.',['Dossiers récents avec leur avancement sur 9 jalons','Calendrier des fins de franchise et des échéances','Journal d’activité de l’équipe']],
        ['fiche-dossier','Dossiers','Tout le dossier sur une seule fiche','Marge estimée et réelle, état de la facturation, documents validés, alerte de franchise et les 9 jalons du processus douanier.',['Passage au jalon suivant en un clic','Onglets Documents, Conteneurs, Coûts, Facture, Historique, Alertes']],
        ['passage-de-jalon-modale','Dossiers','Chaque étape validée, datée et commentée','Un jalon ne se franchit que si sa condition est remplie. La date et le commentaire restent dans l’historique du dossier.',['Condition de passage affichée avant de valider','Aucune étape sautée']],
        ['conteneurs','Conteneurs','Vos conteneurs et leurs échéances','Au port, sortis ou restitués : filtrez la liste et voyez d’un regard la fin de franchise et l’alerte associée.',['Alerte J0, J-1 ou J-2 sur chaque ligne','Recherche par numéro, dossier ou client']],
        ['alertes','Alertes','Chaque échéance annoncée à l’avance','Franchise, document à fournir, facture à échéance, arrivée proche : toutes vos alertes, classées par priorité.',['Filtres Toutes, Non lues, Critiques','Ouvrir le dossier concerné ou marquer comme lue']],
        ['facturation','Facturation','Facturez et suivez chaque règlement','Les factures de chaque dossier avec leur état, le total, les acomptes reçus et le solde à venir.',['États Émise, Partiellement payée, Payée','Marge du dossier sous les yeux','Version PDF de la facture']],
    ];
    // Dimensions intrinsèques des captures : évite tout décalage de mise en page.
    $dim = static function (string $nom): array {
        $taille = @getimagesize(public_path('img/captures/'.$nom.'.webp'));

        return $taille ? [$taille[0], $taille[1]] : [1600, 1000];
    };
@endphp
<section class="vt vt-section" id="apercu">
<div class="vt-entete">
<div>
<p class="vt-eyebrow" data-r>Aperçu</p>
<h2 data-r>Voyez ce que vous piloterez dès le premier dossier.</h2>
<p class="vt-intro" data-r>Parcourez six écrans de Jalon avec des données fictives. Cliquez sur une image pour l’agrandir.</p>
</div>
<span class="vt-index">03 / 07</span>
</div>
<div class="gx">
<div class="gx-visuel" data-r>
<div class="gx-cadre">
<button type="button" class="gx-ouvrir" id="gxOuvrir" data-zoom="{{ asset('img/captures/'.$ecrans[0][0].'.webp') }}" aria-label="Agrandir l’aperçu">
<span class="gx-images">
@foreach ($ecrans as $i => $e)
<img class="gx-img @if ($i === 0) actif @endif" src="{{ asset('img/captures/'.$e[0].'.webp') }}" alt="{{ $e[2] }}" width="{{ $dim($e[0])[0] }}" height="{{ $dim($e[0])[1] }}" @if ($i > 0) aria-hidden="true" loading="lazy" @endif decoding="async">
@endforeach
</span>
</button>
<div class="gx-pied"><span class="gx-compteur"><b id="gxNum" aria-live="polite">01</b> / {{ str_pad(count($ecrans), 2, '0', STR_PAD_LEFT) }}</span><span>Cliquez pour agrandir</span></div>
</div>
<p class="vt-note">Maquettes filigranées, données fictives.</p>
</div>

<ol class="gx-texte" id="gxListe">
@foreach ($ecrans as $i => $e)
<li data-ecran="{{ $i }}" class="@if ($i === 0) actif @endif">
<button type="button" class="gx-mini" data-zoom="{{ asset('img/captures/'.$e[0].'.webp') }}" aria-label="Agrandir : {{ $e[2] }}"><img src="{{ asset('img/captures/'.$e[0].'.webp') }}" alt="{{ $e[2] }}" width="{{ $dim($e[0])[0] }}" height="{{ $dim($e[0])[1] }}" loading="lazy" decoding="async"></button>
<p class="vt-eyebrow">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} · {{ $e[1] }}</p>
<h3>{{ $e[2] }}</h3>
<p>{{ $e[3] }}</p>
<ul>@foreach ($e[4] as $pt)<li>{{ $pt }}</li>@endforeach</ul>
</li>
@endforeach
</ol>
</div>

<div class="bande-cta" data-r>
<p>Votre prochain dossier peut commencer ici.<small>Créez votre espace solo en quelques minutes, sans carte bancaire.</small></p>
@if ($urlInscription)<x-bouton :href="$urlInscription" taille="petit">Je crée mon espace</x-bouton>@endif
</div>
</section>
<dialog class="lb" id="lb" aria-label="Aperçu agrandi">
<button type="button" class="lb-fermer" id="lbFermer">Fermer</button>
<img alt="">
</dialog>

<section class="vt vt-section" id="modules">
<div class="vt-entete">
<div>
<p class="vt-eyebrow" data-r>Tout votre transit, au même endroit</p>
<h2 data-r>Du dossier à la facture, gardez le fil.</h2>
<p class="vt-intro" data-r>Retrouvez l’essentiel pour faire avancer vos dossiers, suivre vos coûts et tenir votre équipe au courant.</p>
</div>
<span class="vt-index">04 / 07</span>
</div>
<div class="mod">
<div class="mod-famille" data-r>
<h3>Suivre</h3>
<p>Sachez toujours où en est la marchandise.</p>
<ul>
<li><b>Dossiers</b><span>Retrouvez un dossier par client, référence ou conteneur.</span></li>
<li><b>Étapes et documents</b><span>Voyez ce qui est fait et ce qu’il reste à fournir.</span></li>
<li><b>Conteneurs</b><span>Gardez les dates de franchise et alertes en vue.</span></li>
</ul>
</div>
<div class="mod-famille" data-r style="--d:1">
<h3>Facturer</h3>
<p>Reliez les dépenses au travail réalisé.</p>
<ul>
<li><b>Débours et marge</b><span>Suivez les coûts et la marge de chaque dossier.</span></li>
<li><b>Factures</b><span>Gérez acomptes, règlements et soldes à venir.</span></li>
<li><b>Suivi client</b><span>Partagez l’avancement avec un simple code.</span></li>
</ul>
</div>
<div class="mod-famille" data-r style="--d:2">
<h3>Piloter</h3>
<p>Gardez une vue claire sur votre agence.</p>
<ul>
<li><b>Vue d’ensemble</b><span>Activité, marge et prochaines échéances.</span></li>
<li><b>Équipe</b><span>Chacun retrouve les accès utiles à son rôle.</span></li>
<li><b>Historique et exports</b><span>Retrouvez les actions et exportez vos données.</span></li>
</ul>
</div>
</div>
</section>

<section class="vt vt-section" id="securite">
<div class="vt-entete">
<div>
<p class="vt-eyebrow" data-r>Confiance</p>
<h2 data-r>Vos données restent les vôtres.</h2>
</div>
<span class="vt-index">05 / 07</span>
</div>
<div class="secu">
@if ($connexionChiffree)
<div data-r><b>Connexion chiffrée</b><p>Les échanges avec l’application sont protégés en transit.</p></div>
@endif
<div data-r style="--d:1"><b>Données isolées</b><p>Chaque agence ne voit que ses dossiers, clients et factures.</p></div>
<div data-r style="--d:2"><b>Permissions par rôle</b><p>Administrateur, transitaire, comptable : chacun accède à ce qui le concerne.</p></div>
<div data-r style="--d:3"><b>Documents privés</b><p>Stockage non public, téléchargement après vérification des droits.</p></div>
</div>
@if ($urlConditions)
<p class="secu-lien"><a href="{{ $urlConditions }}">Conditions d’utilisation et propriété intellectuelle</a></p>
@endif
</section>

<section class="vt vt-section" id="offres">
<div class="vt-entete">
<div>
<p class="vt-eyebrow" data-r>Deux façons de démarrer</p>
<h2 data-r>Seul ou avec votre équipe.</h2>
<p class="vt-intro" data-r>Jalon s’installe selon la taille de votre structure. Aucune carte bancaire demandée pour créer un espace.</p>
</div>
<span class="vt-index">06 / 07</span>
</div>
<div class="offres">
<article class="offre" data-r>
<h3>Transitaire solo</h3>
<p class="pour">Indépendant · Opérationnel le jour même, sans carte bancaire</p>
<ul>
<li>Votre espace créé en quelques minutes</li>
<li>Dossiers, conteneurs, débours, marge et factures PDF</li>
<li>Suivi client par code, sans compte</li>
<li>Exports CSV et journal d’activité</li>
</ul>
<div class="cta">@if ($urlInscription)<x-bouton :href="$urlInscription">Je suis solo : créer mon espace</x-bouton>@endif</div>
<p class="cta-lien">@if ($urlDemo)<a href="{{ $urlDemo }}">Voir d’abord une démo de 20 minutes</a>@endif</p>
</article>
<article class="offre offre--agence" data-r style="--d:1">
<h3>Agence de transit</h3>
<p class="pour">Équipe multi-rôles · Instance dédiée &amp; paramétrage à Lomé</p>
<ul>
<li>Rôles (Admin, Transitaire, Comptable), permissions et invitations par e-mail</li>
<li>Installation accompagnée par l’équipe Jalon</li>
<li>Facturation et workflow adaptés à vos régimes</li>
</ul>
<div class="cta">@if ($urlDemo)<a href="{{ $urlDemo }}" class="btn btn-encre">Demander une démo</a>@endif</div>
<p class="cta-lien">@if ($urlInscriptionAgence)<a href="{{ $urlInscriptionAgence }}">Ou demander un espace agence</a>@endif</p>
</article>
</div>
<p class="offre-note">Les tarifs sont présentés lors de la prise de contact, selon la taille de votre structure.</p>
</section>

<section class="vt vt-section" id="agences-pilotes">
<div class="vt-entete">
<div>
<p class="vt-eyebrow" data-r>Programme agences pionnières</p>
<h2 data-r>Les premières agences sont accompagnées à l’installation.</h2>
<p class="vt-intro" data-r>Vous démarrez avec l’équipe Jalon, pas avec un mode d’emploi.</p>
</div>
<div class="cameo" data-r aria-hidden="true">
<svg viewBox="0 0 200 120" role="presentation" focusable="false">
<line class="sol" x1="8" y1="104" x2="192" y2="104"/>
<rect class="trait" x="110" y="72" width="72" height="32" rx="3"/>
<line class="trait" x1="128" y1="72" x2="128" y2="104"/>
<line class="trait" x1="164" y1="72" x2="164" y2="104"/>
<circle class="trait" cx="62" cy="38" r="9"/>
<path class="trait" d="M62 47 V74"/>
<path class="trait" d="M62 74 L53 103 M62 74 L71 103"/>
<path class="trait" d="M62 56 L48 70"/>
<path class="trait" d="M62 57 L78 66"/>
<rect class="accent" x="76" y="60" width="16" height="20" rx="2"/>
<path class="accent-fin" d="M80 67 H88 M80 72 H86"/>
</svg>
</div>
</div>
<div class="pionniers">
<div data-r><i>01</i><b>Installation accompagnée</b><p>Nous paramétrons vos jalons, vos documents et votre facturation avec vous.</p></div>
<div data-r style="--d:1"><i>02</i><b>Ligne directe</b><p>Un interlocuteur unique à Lomé, joignable pendant la mise en route.</p></div>
<div data-r style="--d:2"><i>03</i><b>Vos retours comptent</b><p>Les demandes des premières agences entrent dans la feuille de route du produit.</p></div>
</div>
</section>

<section class="vt vt-section" id="prevu">
<div class="vt-entete">
<div>
<p class="vt-eyebrow" data-r>Ce qui arrive</p>
<h2 data-r>Prévu, pas encore disponible.</h2>
</div>
<span class="vt-index">07 / 07</span>
</div>
<div class="pv" data-r><span>Bot WhatsApp de suivi</span><span>Notifications par SMS</span><span>Application mobile</span><span>Paiement en ligne</span><span>Module transporteur</span></div>
</section>

<section class="vt vt-section" id="faq">
<div class="vt-entete">
<div>
<p class="vt-eyebrow" data-r>Questions fréquentes</p>
<h2 data-r>Vous vous demandez peut-être…</h2>
</div>
</div>
<div class="fq" data-r>
<details><summary>Jalon remplace-t-il GUCE ou SEGUCE ?</summary><p>Il les complète. GUCE, SEGUCE et SYDONIA restent indispensables pour les démarches officielles ; Jalon prend en charge ce qui les entoure : vos dossiers, vos équipes, vos coûts et la relation avec vos clients.</p></details>
<details><summary>Mon client a-t-il besoin d’un compte ?</summary><p>Non. Il peut suivre son dossier avec un simple code de suivi. Vous pouvez aussi lui ouvrir un portail en lecture seule.</p></details>
<details><summary>Quelle différence entre solo et agence ?</summary><p>Le transitaire solo crée son espace lui-même et travaille seul. L’agence envoie une demande, nous la contactons, puis Jalon est installé pour elle avec son équipe et ses rôles.</p></details>
<details><summary>Où sont stockés mes documents ?</summary><p>Dans un espace privé du serveur, jamais accessible par un lien public. L’accès est contrôlé selon vos droits.</p></details>
<details><summary>Combien de temps pour démarrer ?</summary><p>Un espace solo est utilisable le jour même. Pour une agence, comptez une session de paramétrage avec l’équipe Jalon : jalons, documents exigés, rôles et facturation.</p></details>
<details><summary>Quel est le prix ?</summary><p>Nous vous présentons l’offre lors de la prise de contact, selon la taille de votre structure et le nombre de dossiers traités.</p></details>
</div>
</section>

<section class="vt" style="padding-top:8px">
<div class="vt-final" data-r>
<h2>Faites de votre prochain dossier le premier dossier suivi dans Jalon.</h2>
<p>Commencez en solo en quelques minutes, ou découvrez avec nous le paramétrage adapté à votre agence.</p>
<div class="vt-actions">
@if ($urlInscription)<x-bouton :href="$urlInscription">Créer mon espace solo</x-bouton>@endif
@if ($urlParler)<a href="{{ $urlParler }}" class="btn btn-encre"@if ($demoExterne) target="_blank" rel="noopener"@endif>Parler à l’équipe Jalon</a>@endif
</div>
</div>
</section>
</main>

<footer class="vt-pied">
<div class="vt">
<div class="vt-pied-haut">
<div class="vt-marque">
<x-logo :hauteur="26" />
<p>Le suivi des dossiers de transit et de douane, du premier document à la livraison.</p>
<span class="lieu">Lomé, Togo</span>
</div>

<div class="vt-col">
<h3>Produit</h3>
<ul>
<li><a href="#solution">La solution</a></li>
<li><a href="#journee">Une journée avec Jalon</a></li>
<li><a href="#apercu">Aperçu de l’interface</a></li>
<li><a href="#modules">Les modules</a></li>
<li><a href="#offres">Les offres</a></li>
</ul>
</div>

<div class="vt-col">
<h3>Compte</h3>
<ul>
@if ($urlConnexion)<li><a href="{{ $urlConnexion }}">Connexion</a></li>@endif
@if ($urlInscription)<li><a href="{{ $urlInscription }}">Créer mon espace</a></li>@endif
@if ($urlDemo)<li><a href="{{ $urlDemo }}">Demander une démo</a></li>@endif
@if ($urlSuivi)<li><a href="{{ $urlSuivi }}">Suivre un dossier</a></li>@endif
</ul>
</div>

<div class="vt-col">
<h3>Informations</h3>
<ul>
@if ($urlConditions)<li><a href="{{ $urlConditions }}">Conditions d’utilisation</a></li>@endif
@if ($lienContact)<li><a href="{{ $lienContact }}">{{ $contactEmail }}</a></li>@endif
<li><a href="#faq">Questions fréquentes</a></li>
</ul>
</div>
</div>

<div class="vt-pied-bas">
<span class="droits">© Jalon, tous droits réservés</span>
<span>Données de démonstration · Interface en français</span>
<a href="#haut">Haut de page ↑</a>
</div>
</div>
</footer>

<script>
(function () {
  var io = new IntersectionObserver(function (entrees) {
    entrees.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('vu'); io.unobserve(e.target); }
    });
  }, { threshold: .15 });
  document.querySelectorAll('[data-r]').forEach(function (el) { io.observe(el); });

  var barre = document.getElementById('barre');
  addEventListener('scroll', function () { barre.classList.toggle('defile', scrollY > 8); }, { passive: true });

  // Lightbox : <dialog> natif (Échap, focus piégé, fond cliquable).
  var lb = document.getElementById('lb'), lbi = lb.querySelector('img');
  var lbFermer = document.getElementById('lbFermer');
  var declencheur = null;

  document.querySelectorAll('[data-zoom]').forEach(function (b) {
    b.addEventListener('click', function () {
      declencheur = b;
      lbi.src = b.dataset.zoom;
      lb.scrollTop = 0;
      lb.showModal();
      document.body.classList.add('modale-ouverte');
      lbFermer.focus();
    });
  });

  // Restitution du contexte : déverrouillage du scroll et focus au déclencheur.
  // Le focus est différé d'un tick car, tant que le dialogue est en couche
  // supérieure, le reste du document est inerte et ne peut pas le recevoir.
  var rendreFocus = function () {
    document.body.classList.remove('modale-ouverte');
    var cible = declencheur;
    declencheur = null;
    if (cible) { setTimeout(function () { cible.focus(); }, 0); }
  };

  var fermerApercu = function () {
    if (lb.open) { lb.close(); }
    rendreFocus();
  };

  lbFermer.addEventListener('click', fermerApercu);
  lb.addEventListener('click', function (e) { if (e.target === lb) { fermerApercu(); } });
  lb.addEventListener('cancel', rendreFocus);
  lb.addEventListener('close', rendreFocus);

  // Menu mobile capsule : ouverture/fermeture + Échap + clic extérieur.
  var menuToggle = document.getElementById('menuToggle');
  var mobileDrawer = document.getElementById('mobileDrawer');
  if (menuToggle && mobileDrawer) {
    var basculerMenu = function (etat) {
      var ouvert = typeof etat === 'boolean' ? etat : mobileDrawer.dataset.open !== 'true';
      mobileDrawer.dataset.open = ouvert ? 'true' : 'false';
      mobileDrawer.setAttribute('aria-hidden', ouvert ? 'false' : 'true');
      menuToggle.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
      menuToggle.setAttribute('aria-label', ouvert ? 'Fermer le menu' : 'Ouvrir le menu');
    };
    menuToggle.addEventListener('click', function () { basculerMenu(); });
    mobileDrawer.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { basculerMenu(false); });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && mobileDrawer.dataset.open === 'true') {
        basculerMenu(false);
        menuToggle.focus();
      }
    });
    document.addEventListener('click', function (e) {
      if (mobileDrawer.dataset.open === 'true' && !e.target.closest('.vt-barre-wrap')) {
        basculerMenu(false);
      }
    });
  }

  // Pilule glissante dans la navigation desktop.
  var navDesktop = document.getElementById('vtNavDesktop');
  var navPill = document.getElementById('vtNavPill');
  var navLinks = document.querySelectorAll('#vtNavDesktop a[data-nav-ancre]');
  if (navDesktop && navPill && navLinks.length) {
    var activeNavLink = null;
    var placerPilule = function (target) {
      if (!target) { navPill.style.opacity = '0'; return; }
      navPill.style.width = target.offsetWidth + 'px';
      navPill.style.transform = 'translateX(' + target.offsetLeft + 'px)';
      navPill.style.opacity = '1';
    };
    var sectionsNav = [];
    navLinks.forEach(function (link) {
      var sec = document.getElementById(link.dataset.navAncre);
      if (sec) { sectionsNav.push({ el: sec }); }
      link.addEventListener('mouseenter', function () { placerPilule(link); });
    });
    navDesktop.addEventListener('mouseleave', function () { placerPilule(activeNavLink); });
    addEventListener('resize', function () { placerPilule(activeNavLink); }, { passive: true });
    var navObs = new IntersectionObserver(function (entrees) {
      entrees.forEach(function (entry) {
        if (entry.isIntersecting) {
          navLinks.forEach(function (l) { l.classList.remove('actif'); });
          var actif = document.querySelector('#vtNavDesktop a[data-nav-ancre="' + entry.target.id + '"]');
          if (actif) {
            actif.classList.add('actif');
            activeNavLink = actif;
            placerPilule(actif);
          }
        }
      });
    }, { rootMargin: '-35% 0px -55% 0px' });
    sectionsNav.forEach(function (s) { navObs.observe(s.el); });
  }

  // Aperçu épinglé : l'écran et sa description changent au fil du scroll.
  var gxItems = document.querySelectorAll('#gxListe > li');
  var gxImgs = document.querySelectorAll('.gx-img');
  var gxNum = document.getElementById('gxNum');
  var gxOuvrir = document.getElementById('gxOuvrir');

  function gxAfficher(i) {
    gxImgs.forEach(function (img, k) {
      var actif = k === i;
      img.classList.toggle('actif', actif);
      img.setAttribute('aria-hidden', actif ? 'false' : 'true');
    });
    gxItems.forEach(function (li, k) { li.classList.toggle('actif', k === i); });
    if (gxNum) { gxNum.textContent = ('0' + (i + 1)).slice(-2); }
    if (gxOuvrir && gxImgs[i]) { gxOuvrir.dataset.zoom = gxImgs[i].src; }
  }

  if (gxItems.length && gxImgs.length) {
    var gxVisible = -1;
    var gxPlanifie = false;

    var gxSync = function () {
      gxPlanifie = false;
      var milieu = innerHeight * 0.5 + scrollY;
      var meilleur = 0;
      var ecart = Infinity;

      gxItems.forEach(function (li, k) {
        var r = li.getBoundingClientRect();
        var centre = r.top + scrollY + r.height / 2;
        var distance = Math.abs(centre - milieu);

        if (distance < ecart) { ecart = distance; meilleur = k; }
      });

      if (meilleur !== gxVisible) {
        gxVisible = meilleur;
        gxAfficher(meilleur);
      }
    };

    addEventListener('scroll', function () {
      if (!gxPlanifie) { gxPlanifie = true; requestAnimationFrame(gxSync); }
    }, { passive: true });
    addEventListener('resize', gxSync);
    gxSync();
  }

  // Carte du héro : interactive (clic sur un jalon ou drag 1:1 sur la jauge)
  // avec ressort amorti Apple (damping: 1.0, response: 0.34).
  var carteJalons = document.getElementById('carteJalons');

  if (carteJalons) {
    var prefersReduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    var carte = carteJalons.closest('.vt-carte');
    var jalons = carteJalons.querySelectorAll('li');
    var btns = carteJalons.querySelectorAll('.vt-jalon-btn');
    var carteEtape = document.getElementById('carteEtape');
    var carteJauge = document.getElementById('carteJauge');
    var cartePoignee = document.getElementById('cartePoignee');
    var track = document.getElementById('carteJaugeTrack');
    var depart = 5;
    var courant = depart;
    var interactionManuelle = false;
    var enPause = false;

    var springVal = (courant + 1) / jalons.length, springTarget = springVal, springVel = 0, springRaf = null, lastT = 0;
    var kStiff = Math.pow((2 * Math.PI) / 0.34, 2);
    var kDamp = (4 * Math.PI * 1.0) / 0.34;

    var peindreJauge = function (ratio) {
      var c = Math.max(0.05, Math.min(1, ratio));
      if (carteJauge) { carteJauge.style.transform = 'scaleX(' + c + ')'; }
      if (cartePoignee) { cartePoignee.style.left = (c * 100) + '%'; }
    };

    var stepSpring = function (now) {
      if (!lastT) { lastT = now; }
      var dt = Math.min(0.032, (now - lastT) / 1000);
      lastT = now;
      if (dt > 0) {
        springVel += (-kStiff * (springVal - springTarget) - kDamp * springVel) * dt;
        springVal += springVel * dt;
      }
      peindreJauge(springVal);
      if (Math.abs(springTarget - springVal) < 0.0008 && Math.abs(springVel) < 0.002) {
        springVal = springTarget; springVel = 0; springRaf = null; lastT = 0; peindreJauge(springVal); return;
      }
      springRaf = requestAnimationFrame(stepSpring);
    };

    var versRatio = function (r, instant) {
      springTarget = r;
      if (instant || prefersReduced) {
        if (springRaf) { cancelAnimationFrame(springRaf); springRaf = null; }
        springVal = r; springVel = 0; lastT = 0; peindreJauge(r); return;
      }
      if (!springRaf) { lastT = 0; springRaf = requestAnimationFrame(stepSpring); }
    };

    var carteDessiner = function (i, instant) {
      courant = Math.max(0, Math.min(jalons.length - 1, i));
      jalons.forEach(function (li, k) {
        li.classList.toggle('fait', k < courant);
        li.classList.toggle('actuel', k === courant);
        if (k === courant) { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
        var muet = li.querySelector('.sr-only');
        if (muet) { muet.textContent = k < courant ? ' (terminé)' : (k === courant ? ' (en cours)' : ''); }
      });
      if (carteEtape) { carteEtape.textContent = 'Étape ' + (courant + 1) + ' sur ' + jalons.length; }
      if (track) { track.setAttribute('aria-valuenow', String(courant + 1)); }
      versRatio((courant + 1) / jalons.length, instant);
    };

    peindreJauge(springVal);

    btns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        interactionManuelle = true;
        carteDessiner(parseInt(btn.dataset.jalonIndex, 10));
      });
    });

    if (track) {
      var dragging = false;
      var ratioX = function (x) {
        var r = track.getBoundingClientRect();
        return Math.max(0, Math.min(1, (x - r.left) / Math.max(1, r.width)));
      };
      track.addEventListener('pointerdown', function (e) {
        dragging = true; interactionManuelle = true;
        track.setPointerCapture(e.pointerId);
        carteDessiner(Math.round(ratioX(e.clientX) * (jalons.length - 1)), true);
      });
      track.addEventListener('pointermove', function (e) {
        if (!dragging) { return; }
        var ratio = ratioX(e.clientX);
        versRatio(Math.max(0.06, ratio), true);
        var idx = Math.min(jalons.length - 1, Math.max(0, Math.floor(ratio * jalons.length)));
        if (idx !== courant) {
          courant = idx;
          jalons.forEach(function (li, k) {
            li.classList.toggle('fait', k < courant);
            li.classList.toggle('actuel', k === courant);
          });
          if (carteEtape) { carteEtape.textContent = 'Étape ' + (courant + 1) + ' sur ' + jalons.length; }
        }
      });
      track.addEventListener('pointerup', function () { if (dragging) { dragging = false; carteDessiner(courant); } });
      track.addEventListener('pointercancel', function () { if (dragging) { dragging = false; carteDessiner(courant); } });
      track.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight' || e.key === 'ArrowUp') { e.preventDefault(); interactionManuelle = true; carteDessiner(courant + 1); }
        else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') { e.preventDefault(); interactionManuelle = true; carteDessiner(courant - 1); }
      });
    }

    if (!prefersReduced) {
      setInterval(function () {
        if (enPause || interactionManuelle) { return; }
        carteDessiner(courant >= jalons.length - 1 ? depart : courant + 1);
      }, 4200);
      ['mouseenter', 'focusin'].forEach(function (nom) { carte.addEventListener(nom, function () { enPause = true; }); });
      ['mouseleave', 'focusout'].forEach(function (nom) { carte.addEventListener(nom, function () { enPause = false; }); });
    }
  }
})();
</script>
</body>
</html>
