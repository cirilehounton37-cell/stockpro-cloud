<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>STOCKPRO CLOUD | Système de gestion commerciale et d'inventaire en ligne</title>
  @include('partials.pwa-head')
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
    :root { --navy: #101d35; --navy-light: #172b49; --green: #18bd8b; --green-light: #42dfad; --gray: #aab8ca; }
    body { background: #f8fafc; color: #1e293b; overflow-x: hidden; }

    /* NAVIGATION */
    .navbar { position: sticky; top: 0; z-index: 100; background: #fff; border-bottom: 1px solid #e2e8f0; padding: 16px 6%; display: flex; justify-content: space-between; align-items: center; }
    .brand { display: flex; align-items: center; gap: 10px; font-size: 20px; font-weight: 800; color: var(--navy); text-decoration: none; }
    .brand-icon { width: 38px; height: 38px; background: var(--green); color: var(--navy); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 900; }
    .brand strong { color: var(--green); }
    .nav-links { display: flex; gap: 28px; }
    .nav-links a { text-decoration: none; color: #475569; font-weight: 600; font-size: 15px; transition: color 0.2s; }
    .nav-links a:hover { color: var(--navy); }
    .nav-actions { display: flex; align-items: center; gap: 15px; }
    .btn-link { background: none; border: none; color: var(--navy); font-weight: 700; font-size: 15px; cursor: pointer; text-decoration: none; }
    .btn-primary { background: var(--green); color: var(--navy); border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer; transition: 0.3s; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .btn-primary:hover { background: var(--green-light); transform: translateY(-2px); }

    /* HERO */
    .hero { text-align: center; padding: 75px 6% 60px; max-width: 1150px; margin: 0 auto; }
    .hero h1 { font-size: clamp(34px, 5vw, 58px); color: var(--navy); line-height: 1.15; margin-bottom: 20px; font-weight: 800; }
    .hero h1 span { color: var(--green); text-decoration: underline wavy rgba(24, 189, 139, 0.4); }
    .hero p { font-size: 18px; color: #475569; max-width: 720px; margin: 0 auto 35px; line-height: 1.6; }
    .hero-buttons { display: flex; justify-content: center; gap: 16px; margin-bottom: 14px; flex-wrap: wrap; }
    .btn-large { padding: 16px 32px; font-size: 16px; border-radius: 10px; }
    .btn-secondary { background: #e2e8f0; color: var(--navy); border: none; padding: 16px 28px; border-radius: 10px; font-weight: 700; font-size: 16px; cursor: pointer; text-decoration: none; transition: 0.2s; }
    .btn-secondary:hover { background: #cbd5e1; }
    .hero-note { font-size: 13px; color: #64748b; margin-bottom: 45px; }

    /* MOCKUP */
    .mockup-window { background: var(--navy); border-radius: 16px; padding: 20px; box-shadow: 0 25px 60px rgba(16, 29, 53, 0.25); text-align: left; color: #fff; }
    .mockup-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
    .mockup-dots { display: flex; gap: 8px; }
    .dot { width: 12px; height: 12px; border-radius: 50%; }
    .dot.red { background: #ef4444; } .dot.yellow { background: #f59e0b; } .dot.green { background: #10b981; }
    .mockup-badge { font-size: 12px; color: var(--green-light); font-weight: 700; background: rgba(24, 189, 139, 0.14); padding: 4px 10px; border-radius: 999px; }
    .mockup-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; }
    .stat-box { background: var(--navy-light); padding: 18px; border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.08); }
    .stat-box span { font-size: 12px; color: var(--gray); display: block; }
    .stat-box h3 { font-size: 18px; color: var(--green-light); margin-top: 8px; font-weight: 700; }

    /* SECTIONS */
    .workflow-section { background: #fff; padding: 70px 6%; text-align: center; }
    .section-title { font-size: 34px; color: var(--navy); margin-bottom: 14px; font-weight: 800; }
    .section-sub { color: #64748b; max-width: 650px; margin: 0 auto 45px; font-size: 16px; }
    .workflow-box { max-width: 900px; margin: 0 auto; background: #f1f5f9; padding: 35px 25px; border-radius: 20px; display: flex; justify-content: space-around; align-items: center; flex-wrap: wrap; gap: 20px; }
    .step-item { display: flex; flex-direction: column; align-items: center; gap: 12px; font-weight: 700; color: var(--navy); font-size: 18px; }
    .step-icon { width: 75px; height: 75px; background: #fff; border-radius: 18px; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.06); }
    .step-icon svg { width: 34px; height: 34px; }
    .step-arrow { color: var(--green); display: flex; align-items: center; }
    .step-arrow svg { width: 26px; height: 26px; }

    .features-section { padding: 70px 6%; max-width: 1200px; margin: 0 auto; }
    .features-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .feat-card { background: #fff; padding: 28px; border-radius: 16px; border: 1px solid #e2e8f0; transition: transform 0.25s, box-shadow 0.25s; }
    .feat-card:hover { transform: translateY(-4px); box-shadow: 0 14px 30px rgba(16, 29, 53, 0.07); }
    .feat-icon-box { width: 48px; height: 48px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px; }
    .feat-icon-box svg { width: 24px; height: 24px; }
    .feat-card h3 { font-size: 19px; color: var(--navy); margin-bottom: 8px; }
    .feat-card p { font-size: 14.5px; color: #64748b; line-height: 1.6; }

    .cta-banner { background: var(--navy); color: #fff; text-align: center; padding: 65px 6%; }
    .cta-banner h2 { font-size: 34px; margin-bottom: 14px; }
    .cta-banner p { color: var(--gray); margin-bottom: 28px; }
    footer { background: #0b1426; color: var(--gray); padding: 28px 6%; display: flex; justify-content: space-between; font-size: 13px; }

    /* OVERLAY (CHARGEMENT + LOGIN / REGISTER) */
    .overlay { position: fixed; inset: 0; background: rgba(11, 20, 38, 0.94); backdrop-filter: blur(6px); display: none; justify-content: center; align-items: center; z-index: 9999; padding: 15px; }

    /* ÉCRAN CHARGEMENT */
    #loadingScreen { display: none; flex-direction: column; align-items: center; color: var(--gray); }
    .spinner-wrapper { position: relative; width: 180px; height: 180px; display: flex; justify-content: center; align-items: center; }
    .spinner-dots { width: 100%; height: 100%; animation: spin 2s linear infinite; }
    .percentage-circle { position: absolute; width: 82px; height: 82px; border-radius: 50%; background-color: rgba(24, 189, 139, 0.14); border: 1px solid rgba(24, 189, 139, 0.35); display: flex; justify-content: center; align-items: center; font-size: 24px; font-weight: bold; color: var(--green-light); }
    .loading-text { margin-top: 12px; text-align: center; }
    .loading-text .main { font-size: 22px; display: block; color: #fff; font-weight: 700; }
    .loading-text .sub { font-size: 14px; opacity: 0.85; color: var(--gray); }
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

    /* CARTE LOGIN / REGISTER HARMONISÉE BLEU NUIT & VERT */
    .card { position: relative; display: none; width: 820px; max-width: 100%; min-height: 470px; background: var(--navy); border: 2px solid var(--green); box-shadow: 0 25px 60px rgba(0, 0, 0, 0.55); border-radius: 14px; overflow: hidden; color: #fff; }
    .close-btn { position: absolute; top: 12px; right: 16px; background: none; border: none; color: #fff; font-size: 22px; cursor: pointer; z-index: 10; opacity: 0.8; }
    .close-btn:hover { opacity: 1; color: var(--green-light); }
    .form-side { width: 55%; padding: 34px 36px; display: flex; flex-direction: column; justify-content: center; background: var(--navy); }
    .form-side h2 { font-size: 26px; text-align: center; margin-bottom: 18px; color: #fff; }
    .input-box { margin-bottom: 14px; }
    .input-box label { display: block; font-size: 12.5px; color: var(--green-light); margin-bottom: 4px; font-weight: 600; }
    .input-box input { width: 100%; padding: 9px 10px; background: rgba(255, 255, 255, 0.04); border: none; border-bottom: 2px solid rgba(255, 255, 255, 0.35); border-radius: 6px 6px 0 0; color: #fff; font-size: 14.5px; outline: none; transition: border-color 0.2s; }
    .input-box input:focus { border-bottom-color: var(--green); background: rgba(24, 189, 139, 0.08); }
    .btn-submit { width: 100%; padding: 12px; margin-top: 10px; background: linear-gradient(90deg, var(--green), var(--green-light)); border: none; border-radius: 30px; color: var(--navy); font-size: 15px; font-weight: 800; cursor: pointer; transition: transform 0.2s; }
    .btn-submit:hover { transform: translateY(-1px); }
    .switch-text { text-align: center; font-size: 13px; margin-top: 14px; color: var(--gray); }
    .switch-text button { background: none; border: none; color: var(--green-light); font-weight: bold; cursor: pointer; text-decoration: underline; font-size: 13px; margin-left: 5px; }
    .welcome-side { width: 45%; padding: 36px; background: linear-gradient(145deg, var(--navy-light) 0%, #0d5e48 65%, var(--green) 100%); display: flex; flex-direction: column; justify-content: center; text-align: center; }
    .welcome-side h2 { font-size: 26px; text-transform: uppercase; margin-bottom: 12px; color: #fff; }
    .welcome-side p { font-size: 14px; line-height: 1.6; color: #e2e8f0; }
    .auth-error { background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.5); color: #fecaca; padding: 9px 12px; border-radius: 8px; font-size: 12.5px; margin-bottom: 14px; }
    .auth-links { display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; color: var(--gray); margin-top: 6px; }
    .auth-links a { color: var(--green-light); text-decoration: none; }
    .auth-links a:hover { text-decoration: underline; }

    @media (max-width: 850px) {
      .nav-links { display: none; }
      .mockup-grid { grid-template-columns: repeat(2, 1fr); }
      .features-grid { grid-template-columns: 1fr; }
      .card { flex-direction: column; height: auto; max-height: 92vh; overflow-y: auto; }
      .form-side, .welcome-side { width: 100%; padding: 26px 20px; }
      footer { flex-direction: column; gap: 10px; text-align: center; }
    }
  </style>
</head>
<body>

  <header class="navbar">
    <a href="{{ url('/') }}" class="brand">
      <div class="brand-icon">S</div>
      <span>STOCKPRO <strong>CLOUD</strong></span>
    </a>
    <nav class="nav-links">
      <a href="#flux">Fonctionnement</a>
      <a href="#fonctionnalites">Fonctionnalités</a>
      <a href="#demarrer">Avantages</a>
    </nav>
    <div class="nav-actions">
      @auth
        @if (Auth::user()->isSuperAdmin())
          <a href="{{ route('super-admin.dashboard') }}" class="btn-primary">Espace Super Admin</a>
        @else
          <a href="{{ route('dashboard') }}" class="btn-primary">Tableau de bord</a>
        @endif
      @else
        <button type="button" class="btn-link" onclick="demarrerAcces('login')">Se connecter</button>
        <button type="button" class="btn-primary" onclick="demarrerAcces('register')">Créer mon entreprise</button>
      @endauth
    </div>
  </header>

  <section class="hero">
    <h1>Un système d'inventaire <span>moderne</span></h1>
    <p>Réduisez les ruptures de stock, accélérez vos ventes au comptoir, contrôlez vos entrées, sorties, dettes et dépenses, et pilotez votre entreprise en temps réel en FCFA (XOF).</p>
    <div class="hero-buttons">
      @auth
        @if (Auth::user()->isSuperAdmin())
          <a href="{{ route('super-admin.dashboard') }}" class="btn-primary btn-large">Accéder à la console plateforme</a>
        @else
          <a href="{{ route('dashboard') }}" class="btn-primary btn-large">Accéder à mon espace</a>
        @endif
      @else
        <button type="button" class="btn-primary btn-large" onclick="demarrerAcces('register')">Lancez-vous - Créer votre espace !</button>
        <button type="button" class="btn-secondary" onclick="demarrerAcces('login')">Accéder à mon espace</button>
      @endauth
      <button type="button" data-pwa-install-btn onclick="installStockProPwa()" class="btn-secondary" style="border: 1px solid #cbd5e1;">
        ↓ Installer l'application
      </button>
    </div>
    <div class="hero-note">Application Cloud multi-entreprises • Calculs précis en FCFA • Accès multi-appareils sécurisé</div>

    <div class="mockup-window">
      <div class="mockup-header">
        <div class="mockup-dots">
          <span class="dot red"></span><span class="dot yellow"></span><span class="dot green"></span>
        </div>
        <span class="mockup-badge">STOCKPRO CLOUD • Aperçu plateforme</span>
      </div>
      <div class="mockup-grid">
        <div class="stat-box" style="border-top: 3px solid #8B5CF6;"><span>Catalogue &amp; Codes-barres</span><h3 style="color:#C4B5FD;">Stocks en temps réel</h3></div>
        <div class="stat-box" style="border-top: 3px solid #EC4899;"><span>Caisse &amp; Mobile Money</span><h3 style="color:#F9A8D4;">MTN • Moov • Celtiis</h3></div>
        <div class="stat-box" style="border-top: 3px solid #F97316;"><span>Dettes, Achats &amp; Dépenses</span><h3 style="color:#FDBA74;">Suivi financier XOF</h3></div>
        <div class="stat-box" style="border-top: 3px solid #06B6D4;"><span>Factures PDF &amp; Exports</span><h3 style="color:#67E8F9;">Rapports multi-périodes</h3></div>
      </div>
    </div>
  </section>

  <section class="workflow-section" id="flux">
    <h2 class="section-title">Réassorts sans faille</h2>
    <p class="section-sub">Ne tombez jamais en rupture de stock grâce au suivi automatique des commandes fournisseurs et des entrées en magasin.</p>
    <div class="workflow-box">
      <div class="step-item"><div class="step-icon" style="color:#F97316;"><x-icon name="truck" /></div><span>Réassort</span></div>
      <div class="step-arrow"><x-icon name="arrow-right" /></div>
      <div class="step-item"><div class="step-icon" style="color:#2563EB;"><x-icon name="shield-check" /></div><span>Contrôle qualité</span></div>
      <div class="step-arrow"><x-icon name="arrow-right" /></div>
      <div class="step-item"><div class="step-icon" style="color:#06B6D4;"><x-icon name="warehouse" /></div><span>Stockage</span></div>
    </div>
  </section>

  <section class="features-section" id="fonctionnalites">
    <h2 class="section-title" style="text-align: center;">Toutes des fonctionnalités bien pensées</h2>
    <p class="section-sub" style="text-align: center;">Tout ce dont vous avez besoin pour piloter votre commerce, boutique informatique, téléphonie ou entrepôt au quotidien.</p>
    <div class="features-grid">
      <div class="feat-card"><span class="feat-icon-box" style="background:rgba(139,92,246,0.12);color:#8B5CF6;"><x-icon name="package" /></span><h3>Gestion des produits</h3><p>Ajoutez vos articles avec photos, codes-barres, prix d'achat, prix de vente et seuils d'alerte.</p></div>
      <div class="feat-card"><span class="feat-icon-box" style="background:rgba(236,72,153,0.12);color:#EC4899;"><x-icon name="shopping-cart" /></span><h3>Suivi des ventes</h3><p>Enregistrez vos ventes au comptoir rapidement (Espèces, MTN MoMo, Moov, Celtiis, Crédit) et mettez à jour votre stock automatiquement.</p></div>
      <div class="feat-card"><span class="feat-icon-box" style="background:rgba(249,115,22,0.12);color:#F97316;"><x-icon name="receipt" /></span><h3>Facturation instantanée</h3><p>Générez et imprimez des factures, reçus de paiement, bons d'entrée/sortie et relevés en PDF en un clic.</p></div>
      <div class="feat-card"><span class="feat-icon-box" style="background:rgba(99,102,241,0.12);color:#6366F1;"><x-icon name="chart-no-axes-combined" /></span><h3>Statistiques en temps réel</h3><p>Suivez votre chiffre d'affaires, vos dépenses, vos bénéfices nets et vos produits les plus vendus jour après jour.</p></div>
      <div class="feat-card"><span class="feat-icon-box" style="background:rgba(6,182,212,0.12);color:#06B6D4;"><x-icon name="history" /></span><h3>Traçabilité complète</h3><p>Conservez l'historique exact de chaque mouvement : entrées, sorties, retours, inventaires et journal d'activité.</p></div>
      <div class="feat-card"><span class="feat-icon-box" style="background:rgba(16,185,129,0.12);color:#10B981;"><x-icon name="cloud" /></span><h3>Plateforme Cloud SaaS</h3><p>Chaque entreprise dispose de son espace isolé et sécurisé, accessible depuis ordinateur, tablette ou smartphone.</p></div>
    </div>
  </section>

  <section class="cta-banner" id="demarrer">
    <h2>Être organisé n'a jamais été aussi agréable</h2>
    <p>Rejoignez les entreprises qui maîtrisent leur stock et développent leur activité sur STOCKPRO CLOUD.</p>
    @auth
      <a href="{{ Auth::user()->isSuperAdmin() ? route('super-admin.dashboard') : route('dashboard') }}" class="btn-primary btn-large">Ouvrir mon tableau de bord</a>
    @else
      <button type="button" class="btn-primary btn-large" onclick="demarrerAcces('register')">Lancez-vous - Créer votre entreprise !</button>
    @endauth
  </section>

  <footer>
    <span>© <span id="year"></span> STOCKPRO CLOUD — Tous droits réservés.</span>
    <span>Solution SaaS professionnelle de gestion commerciale et d'inventaire.</span>
  </footer>

  <!-- OVERLAY CHARGEMENT + LOGIN / REGISTER -->
  <div class="overlay" id="overlayScreen">
    <div id="loadingScreen">
      <div class="spinner-wrapper">
        <svg class="spinner-dots" viewBox="0 0 200 200">
          <g fill="#42dfad">
            <circle cx="100" cy="22" r="10.5" opacity="1.00" /><circle cx="130" cy="28" r="10.0" opacity="0.94" />
            <circle cx="155" cy="45" r="9.5" opacity="0.88" /><circle cx="172" cy="70" r="9.0" opacity="0.82" />
            <circle cx="178" cy="100" r="8.5" opacity="0.76" /><circle cx="172" cy="130" r="8.0" opacity="0.70" />
            <circle cx="155" cy="155" r="7.5" opacity="0.64" /><circle cx="130" cy="172" r="7.0" opacity="0.58" />
            <circle cx="100" cy="178" r="6.5" opacity="0.52" /><circle cx="70" cy="172" r="6.0" opacity="0.46" />
            <circle cx="45" cy="155" r="5.5" opacity="0.40" /><circle cx="28" cy="130" r="5.0" opacity="0.34" />
            <circle cx="22" cy="100" r="4.5" opacity="0.28" /><circle cx="28" cy="70" r="4.0" opacity="0.22" />
            <circle cx="45" cy="45" r="3.5" opacity="0.18" /><circle cx="70" cy="28" r="3.0" opacity="0.14" />
          </g>
        </svg>
        <div class="percentage-circle" id="percent">0%</div>
      </div>
      <div class="loading-text">
        <span class="main" id="loadingMainText">Chargement...</span>
        <span class="sub" id="loadingSubText">Préparation de votre espace sécurisé</span>
      </div>
    </div>

    <div class="card" id="loginBox">
      <button type="button" class="close-btn" onclick="fermerOverlay()" aria-label="Fermer">✕</button>
      <div class="form-side">
        <h2>Connexion</h2>
        @if ($errors->any() && old('auth_mode') === 'login')
          <div class="auth-error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('login') }}" onsubmit="soumettreFormulaire(event)">
          @csrf
          <input type="hidden" name="auth_mode" value="login">
          <div class="input-box">
            <label for="modal_login_email">Adresse email</label>
            <input id="modal_login_email" type="email" name="email" value="{{ old('auth_mode') === 'login' ? old('email') : '' }}" required autocomplete="username">
          </div>
          <div class="input-box">
            <label for="modal_login_password">Mot de passe</label>
            <input id="modal_login_password" type="password" name="password" required autocomplete="current-password">
          </div>
          <div class="auth-links">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
              <input type="checkbox" name="remember"> Se souvenir de moi
            </label>
            @if (Route::has('password.request'))
              <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
            @endif
          </div>
          <button type="submit" class="btn-submit">Se connecter</button>
        </form>
        <div class="switch-text">Pas encore d'espace entreprise ? <button type="button" onclick="afficherRegister()">Créer un compte</button></div>
      </div>
      <div class="welcome-side">
        <h2>Bon retour !</h2>
        <p>Retrouvez vos stocks, ventes, factures et statistiques en temps réel sur votre espace sécurisé STOCKPRO CLOUD.</p>
      </div>
    </div>

    <div class="card" id="registerBox">
      <button type="button" class="close-btn" onclick="fermerOverlay()" aria-label="Fermer">✕</button>
      <div class="welcome-side">
        <h2>Bienvenue !</h2>
        <p>Créez l'espace de travail dédié et isolé pour votre entreprise en moins d'une minute.</p>
      </div>
      <div class="form-side">
        <h2>Créer mon entreprise</h2>
        @if ($errors->any() && old('auth_mode') === 'register')
          <div class="auth-error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('register') }}" onsubmit="soumettreFormulaire(event)">
          @csrf
          <input type="hidden" name="auth_mode" value="register">
          <div class="input-box">
            <label for="modal_company_name">Nom de l'entreprise / boutique</label>
            <input id="modal_company_name" type="text" name="company_name" value="{{ old('company_name') }}" required>
          </div>
          <div class="input-box">
            <label for="modal_reg_name">Nom du responsable</label>
            <input id="modal_reg_name" type="text" name="name" value="{{ old('auth_mode') === 'register' ? old('name') : '' }}" required>
          </div>
          <div class="input-box">
            <label for="modal_reg_email">Email professionnel</label>
            <input id="modal_reg_email" type="email" name="email" value="{{ old('auth_mode') === 'register' ? old('email') : '' }}" required>
          </div>
          <div class="input-box">
            <label for="modal_reg_password">Mot de passe (8 caractères min.)</label>
            <input id="modal_reg_password" type="password" name="password" required minlength="8">
          </div>
          <div class="input-box">
            <label for="modal_reg_password_confirm">Confirmer le mot de passe</label>
            <input id="modal_reg_password_confirm" type="password" name="password_confirmation" required minlength="8">
          </div>
          <button type="submit" class="btn-submit">Créer mon espace</button>
        </form>
        <div class="switch-text">Déjà inscrit ? <button type="button" onclick="afficherLogin()">Se connecter</button></div>
      </div>
    </div>
  </div>

  <script>
    document.getElementById('year').textContent = new Date().getFullYear();

    function lancerAnimationChargement(callback) {
      document.getElementById('overlayScreen').style.display = 'flex';
      document.getElementById('loginBox').style.display = 'none';
      document.getElementById('registerBox').style.display = 'none';
      document.getElementById('loadingScreen').style.display = 'flex';

      let p = 0;
      document.getElementById('percent').textContent = '0%';

      const timer = setInterval(function() {
        p += 4;
        if (p >= 100) {
          document.getElementById('percent').textContent = '100%';
          clearInterval(timer);
          setTimeout(function() {
            if (callback) callback();
          }, 180);
        } else {
          document.getElementById('percent').textContent = p + '%';
        }
      }, 22);
    }

    function demarrerAcces(mode) {
      document.getElementById('loadingMainText').textContent = 'Chargement...';
      document.getElementById('loadingSubText').textContent = 'Préparation de votre espace sécurisé';
      lancerAnimationChargement(function() {
        document.getElementById('loadingScreen').style.display = 'none';
        if (mode === 'register') { afficherRegister(); } else { afficherLogin(); }
      });
    }

    function afficherRegister() {
      document.getElementById('overlayScreen').style.display = 'flex';
      document.getElementById('loadingScreen').style.display = 'none';
      document.getElementById('loginBox').style.display = 'none';
      document.getElementById('registerBox').style.display = 'flex';
    }

    function afficherLogin() {
      document.getElementById('overlayScreen').style.display = 'flex';
      document.getElementById('loadingScreen').style.display = 'none';
      document.getElementById('registerBox').style.display = 'none';
      document.getElementById('loginBox').style.display = 'flex';
    }

    function fermerOverlay() {
      document.getElementById('overlayScreen').style.display = 'none';
    }

    function soumettreFormulaire(e) {
      e.preventDefault();
      const form = e.target;
      document.getElementById('loadingMainText').textContent = 'Connexion sécurisée...';
      document.getElementById('loadingSubText').textContent = 'Vérification auprès du serveur';
      lancerAnimationChargement(function() {
        form.submit();
      });
    }

    @if ($errors->any())
      @if (old('auth_mode') === 'register')
        afficherRegister();
      @elseif (old('auth_mode') === 'login')
        afficherLogin();
      @endif
    @endif
  </script>

  @include('partials.pwa-script')
</body>
</html>
