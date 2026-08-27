{{-- Header facture moderne --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $mois = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
    
    // Récupérer la date du document
    if(isset($document)) {
        if(isset($document->date_facture)) {
            $dateDoc = is_string($document->date_facture) ? \Carbon\Carbon::parse($document->date_facture) : $document->date_facture;
        } elseif(isset($document->date_avoir)) {
            $dateDoc = is_string($document->date_avoir) ? \Carbon\Carbon::parse($document->date_avoir) : $document->date_avoir;
        } elseif(isset($document->date_bon_commande)) {
            $dateDoc = is_string($document->date_bon_commande) ? \Carbon\Carbon::parse($document->date_bon_commande) : $document->date_bon_commande;
        } else {
            $dateDoc = \Carbon\Carbon::now();
        }
    } else {
        $dateDoc = \Carbon\Carbon::now();
    }
    
    // Récupérer le code du document
    $codeDocument = isset($document) && isset($document->code_facture) ? $document->code_facture : 
                    (isset($document) && isset($document->code_avoir) ? $document->code_avoir : 
                    (isset($document) && isset($document->code_bon_commande) ? $document->code_bon_commande : 
                    (isset($document_code) ? $document_code : ($code_document ?? 'N/A'))));
    
    // Récupérer le statut du document
    $statutDocument = isset($document) && isset($document->statut) ? strtoupper($document->statut) : null;
@endphp

<style>
    :root{
      --brand-1: #0b6efd; /* couleur principale */
      --brand-2: #0f172a; /* texte foncé */
      --muted: #6b7280;
      --accent: #e6f0ff;
      --max-width: 1200px;
      --padding: 24px;
      --paper-bg: #ffffff;
      --legal-size: 11px;
    }

    /* Reset léger */
    *{box-sizing:border-box}
    body{font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial; margin:0; background:var(--paper-bg); color:var(--brand-2);}

    /* Conteneur pour centrer la page */
    .doc{
      max-width:var(--max-width);
      margin:18px auto;
      background:var(--paper-bg);
      padding:0 16px 48px;
    }

    /* En-tête principal */
    .letterhead{
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap:20px;
      padding:var(--padding);
      border-bottom:1px solid rgba(15,23,42,0.06);
      position:relative;
    }

    /* Forme décorative top-left */
    .letterhead::before{
      content:"";
      position:absolute;
      left:0; top:0;
      width:160px; height:80px;
      background:#e6f0ff;
      border-bottom-right-radius:80px;
      z-index:0;
      pointer-events:none;
    }

    .logo{
      z-index:1;
      display:flex; align-items:center; gap:12px;
    }
    .logo .mark{
      width:72px; height:72px; border-radius:14px; display:inline-flex; align-items:center; justify-content:center; background:#0b6efd; color:#ffffff; font-weight:700; font-size:20px; flex-shrink:0;
      box-shadow:0 6px 18px rgba(11,110,253,0.12);
      overflow:hidden;
    }
    .logo .mark img{
      width:100%; height:100%; object-fit:contain;
    }
    .logo .company{
      line-height:1; text-align:left;
    }
    .logo .company .name{font-weight:700; font-size:18px; color:var(--brand-2)}
    .logo .company .tag{font-size:12px; color:var(--muted)}

    /* Bloc info principal (adresse, contacts) */
    .info{
      z-index:1;
      flex:1 1 auto;
      display:flex; gap:24px; align-items:flex-start; justify-content:center;
    }
    .info .left, .info .right{min-width:160px}
    .info .left p, .info .right p{margin:0; font-size:13px; color:var(--muted)}
    .info .left p strong{color:var(--brand-2)}

    /* Bloc légal (petit texte) */
    .legal{
      z-index:1;
      text-align:right;
      font-size:var(--legal-size);
      color:var(--muted);
      min-width:230px;
    }
    .legal b{color:var(--brand-2); font-weight:600}

    /* Document title / bandeau optionnel (ex: FACTURE) */
    .doc-title{
      margin-top:18px; display:flex; justify-content:flex-end; padding-right:var(--padding);
    }
    .doc-title .badge{
      background:var(--brand-1); color:white; padding:8px 14px; border-radius:8px; font-weight:700; letter-spacing:0.6px; box-shadow:0 6px 18px rgba(11,110,253,0.08)
    }

    /* Petite info sous l'en-tête (ligne séparatrice stylée) */
    .meta-line{
      display:flex; justify-content:space-between; align-items:center; gap:12px; padding:10px var(--padding); font-size:13px; color:var(--muted)
    }

    /* Media print: optimisations pour PDF/impression */
    @media print{
      :root{--brand-1:#0b6efd}
      body{background:white}
      .doc{box-shadow:none; margin:0}
      .letterhead::before{display:none}
      .doc-title .badge{box-shadow:none}
    }

    /* Responsive */
    @media (max-width:720px){
      .letterhead{flex-direction:column; align-items:flex-start}
      .info{justify-content:flex-start}
      .legal{text-align:left}
      .doc-title{justify-content:flex-start}
    }

    /* Utilitaires pour remplir le contenu du document (exemple) */
    main{padding:20px var(--padding);}
    h1{font-size:20px; margin:0 0 14px}
    p{color:var(--brand-2); margin:0 0 12px}
</style>

<div style="margin-left: 0; margin-right: 0; margin-top: 5px; width: 100%; max-width: 100%; box-sizing: border-box;">
    <!-- EN-TÊTE -->
    <table cellpadding="0" cellspacing="0" style="width: 100%; max-width: 100%; border-collapse: collapse; border-bottom: 2px solid rgba(11,110,253,0.1); padding: 15px 0; margin-bottom: 5px; box-sizing: border-box; table-layout: fixed;">
        <tr>
            <!-- LOGO + NOM -->
            <td style="vertical-align: top; padding: 0; padding-right: 20px; width: 25%; box-sizing: border-box;">
                <table cellpadding="0" cellspacing="0" style="border-collapse: collapse; width: 100%;">
                    <tr>
                        <td style="vertical-align: middle; padding-right: 12px; width: 110px;">
                            <div style="width: 110px; height: 110px; border-radius: 16px; display: inline-block; background: #0b6efd; color: #ffffff; font-weight: 700; font-size: 20px; text-align: center; line-height: 110px; box-shadow: 0 8px 24px rgba(11,110,253,0.2), 0 2px 8px rgba(11,110,253,0.1); overflow: hidden; border: 2px solid rgba(255,255,255,0.2);">
                                @if(file_exists(public_path('images/logo/logo-entreprise.jpg')))
                                    <img src="{{ public_path('images/logo/logo-entreprise.jpg') }}" alt="Logo" style="width: 100%; height: 100%; object-fit: contain; display: block; padding: 8px;">
                                @elseif(file_exists(public_path('images/logo/logo-entreprise.png')))
                                    <img src="{{ public_path('images/logo/logo-entreprise.png') }}" alt="Logo" style="width: 100%; height: 100%; object-fit: contain; display: block; padding: 8px;">
                                @elseif(file_exists(public_path('storage/logo/logo_entreprise.png')))
                                    <img src="{{ public_path('storage/logo/logo_entreprise.png') }}" alt="Logo" style="width: 100%; height: 100%; object-fit: contain; display: block; padding: 8px;">
                                @elseif(file_exists(public_path('images/logo/logo.png')))
                                    <img src="{{ public_path('images/logo/logo.png') }}" alt="Logo" style="width: 100%; height: 100%; object-fit: contain; display: block; padding: 8px;">
                                @else
                                    LOGO
                                @endif
                            </div>
                        </td>
                        <td style="vertical-align: middle;">
                            <div style="line-height: 1.3; text-align: left;">
                                <div style="font-weight: 800; font-size: 17px; color: #0f172a; margin-bottom: 5px; word-wrap: break-word; letter-spacing: -0.3px;">{{ $entreprise->nom ?? 'NOM ENTREPRISE' }}</div>
                                <div style="font-size: 11px; color: #2563eb; font-weight: 600; word-wrap: break-word; text-transform: uppercase; letter-spacing: 0.3px;">
                                    @if($entreprise && $entreprise->activite)
                                        {{ $entreprise->activite }}
                                    @endif
                                    @if($entreprise && $entreprise->centre_rattachement)
                                        @if($entreprise && $entreprise->activite) • @endif
                                        {{ $entreprise->centre_rattachement }}
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>

            <!-- INFOS DE CONTACT -->
            <td style="vertical-align: top; padding: 0; padding-left: 35px; padding-right: 15px; width: 45%; box-sizing: border-box;">
                <table cellpadding="0" cellspacing="0" style="width: 100%; max-width: 100%; border-collapse: collapse; box-sizing: border-box;">
                    <tr>
                        <td style="vertical-align: top; padding-right: 20px; width: 50%;">
                            <div style="margin-bottom: 10px;">
                                <div style="font-size: 11px; color: #2563eb; font-weight: 700; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">Adresse</div>
                                <div style="font-size: 12px; color: #475569; word-wrap: break-word; line-height: 1.5;">
                                    @if($entreprise && $entreprise->adresse)
                                        {{ $entreprise->adresse }}
                                    @endif
                                    @if($entreprise && $entreprise->bp)
                                        @if($entreprise && $entreprise->adresse)<br>@endif
                                        BP {{ $entreprise->bp }}
                                    @endif
                                </div>
                            </div>
                            <div style="margin-bottom: 10px;">
                                <div style="font-size: 11px; color: #2563eb; font-weight: 700; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">Téléphone</div>
                                <div style="font-size: 12px; color: #475569; word-wrap: break-word; line-height: 1.5;">
                                    @if($entreprise && ($entreprise->tel_1 || $entreprise->tel_2))
                                        {{ implode(' / ', array_filter([$entreprise->tel_1, $entreprise->tel_2])) }}
                                    @endif
                                    @if($entreprise && $entreprise->fax)
                                        @if($entreprise && ($entreprise->tel_1 || $entreprise->tel_2))<br>@endif
                                        Fax: {{ $entreprise->fax }}
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td style="vertical-align: top; width: 50%;">
                            <div style="margin-bottom: 10px;">
                                <div style="font-size: 11px; color: #2563eb; font-weight: 700; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">Email</div>
                                <div style="font-size: 12px; color: #475569; word-wrap: break-word; line-height: 1.5;">
                                    @if($entreprise && $entreprise->email)
                                        {{ $entreprise->email }}
                                    @endif
                                </div>
                            </div>
                            <div style="margin-bottom: 10px;">
                                <div style="font-size: 11px; color: #2563eb; font-weight: 700; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">Site web</div>
                                <div style="font-size: 12px; color: #475569; word-wrap: break-word; line-height: 1.5;">
                                    @if($entreprise && $entreprise->site_web)
                                        {{ $entreprise->site_web }}
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>

            <!-- DONNÉES LÉGALES -->
            <td style="vertical-align: top; text-align: left; padding: 0; padding-left: 20px; width: 30%; box-sizing: border-box;">
                <div style="font-size: 10px; color: #6b7280; word-wrap: break-word;">
                    @if($entreprise && $entreprise->siret)
                        <div style="margin-bottom: 10px;">
                            <div style="color: #2563eb; font-weight: 700; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px; font-size: 11px;">Registre</div>
                            <div style="color: #475569; font-size: 11px; line-height: 1.5;">{{ $entreprise->siret }}</div>
                        </div>
                    @endif
                    @if($entreprise && $entreprise->num_contribuable)
                        <div style="margin-bottom: 10px;">
                            <div style="color: #2563eb; font-weight: 700; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px; font-size: 11px;">Identifiant fiscal</div>
                            <div style="color: #475569; font-size: 11px; line-height: 1.5;">{{ $entreprise->num_contribuable }}</div>
                        </div>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <div style="margin-bottom: 10px;">
                            <div style="color: #2563eb; font-weight: 700; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px; font-size: 11px;">Capital social</div>
                            <div style="color: #475569; font-size: 11px; line-height: 1.5;">{{ $entreprise->centre_rattachement }}</div>
                        </div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <!-- Bande bleue avec titre, infos légales et métadonnées -->
    <div style="background-color: #0b6efd; padding: 6px 10px; margin-top: 0px; border-radius: 10px; box-sizing: border-box; overflow: hidden;">
        <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; box-sizing: border-box; table-layout: auto;">
            <tr>
                <!-- Titre du document -->
                <td style="vertical-align: middle; padding-right: 6px; box-sizing: border-box; white-space: nowrap;">
                    <span style="font-weight: 800; font-size: 16px; letter-spacing: 0.8px; text-transform: uppercase; color: #ffffff !important;">
                        {{ $document_title ?? 'FACTURE' }}
                    </span>
                </td>
                
                <!-- N° du document -->
                <td style="vertical-align: middle; padding-right: 6px; font-size: 11px; box-sizing: border-box; white-space: nowrap;">
                    <span style="color: #ffffff !important;">N°: <strong style="font-weight: 700; color: #ffffff !important;">{{ $codeDocument }}</strong></span>
                </td>
                
                @if($statutDocument)
                <!-- Statut -->
                <td style="vertical-align: middle; padding-right: 6px; font-size: 11px; box-sizing: border-box; white-space: nowrap;">
                    <span style="color: #ffffff !important;">Statut: <strong style="font-weight: 700; color: #ffffff !important;">{{ $statutDocument }}</strong></span>
                </td>
                @endif
                
                <!-- Date -->
                <td style="vertical-align: middle; text-align: right; font-size: 11px; box-sizing: border-box; white-space: nowrap;">
                    <span style="color: #ffffff !important;">Date: <strong style="font-weight: 700; color: #ffffff !important;">{{ $dateDoc->format('d/m/Y') }}</strong></span>
                </td>
            </tr>
        </table>
    </div>
</div>
