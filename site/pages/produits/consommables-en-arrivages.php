<?php
// Plaquette « Arrivage de consommables d'imprimantes » — version HTML modernisée
// (textes identiques à l'image d'origine images/plaquette_toner/plaquette_toner.jpg).
$pdf = '<span class="pdf-badge" aria-label="PDF"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" fill="currentColor" opacity=".18"/><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>PDF</span>';

return [
    'title' => 'Consommables, toners, cartouches d\'encre',
    'description' => 'Consommables',
    'hero' => 'Consommables d\'impression',
    'section' => 'Produits',
    'crumbs' => [['Accueil', ''], ['Produits', 'produits'], ['Arrivage de consommables d\'imprimantes', null]],
    'content' => <<<HTML
<p class="toner-docs">Document au format PDF : <a href="https://www.cogidis.com/pdf/plaquette_toner.pdf" rel="alternate">Plaquette $pdf</a> &amp; <a href="https://www.cogidis.com/pdf/notice_toner.pdf" rel="alternate">Notice $pdf</a></p>

<div class="toner-sheet">
  <header class="ts-top">
    <div class="ts-intro">
      <h2 class="ts-title">Arrivage de consommables d’imprimantes</h2>
      <p class="ts-lead">Des consommables originaux à prix discount.</p>
    </div>
    <div class="ts-visual">
      <img src="{{BASE}}/images/plaquette_toner/v2/toners.png" alt="Toners laser" loading="lazy">
      <div class="ts-burst" aria-label="Des consommables originaux à -20% (1)">
        <span>Des consommables originaux à <strong>-20%</strong><sup>(1)</sup></span>
      </div>
    </div>
  </header>

  <ul class="ts-rows">
    <li class="ts-row ts-blue">
      <span class="ts-label"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>Consommables</span>
      <div class="ts-text"><p>Tous types de consommables des principales marques : toners, encre tambours, fours d’imprimantes laser, bacs de récupération, etc…</p></div>
    </li>
    <li class="ts-row ts-gold">
      <span class="ts-label"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>Plus de détail</span>
      <div class="ts-text"><ul>
        <li>Consommables originaux Provenant de stocks invendus ou de retours pour erreur de commandes.</li>
        <li>Emballages pouvant être abîmés dans les précédentes opérations logistiques.</li>
      </ul></div>
    </li>
    <li class="ts-row ts-blue2">
      <span class="ts-label"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>Garantie</span>
      <div class="ts-text"><p>Garantie d’un an sur les consommables.</p></div>
    </li>
    <li class="ts-row ts-orange">
      <span class="ts-label"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17h4V5H2v12h3M14 9h4l4 4v4h-2"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>Disponibilité et conditions de prix</span>
      <div class="ts-text"><ul>
        <li><strong class="ts-hl">Disponibilité sous 48h</strong> pour les références en stock.<sup>(2)</sup></li>
        <li>Franco de port à partir de 400 € HT.</li>
      </ul></div>
    </li>
  </ul>

  <div class="ts-bottom">
    <img src="{{BASE}}/images/plaquette_toner/v2/encres.png" alt="Cartouches d'encre" loading="lazy">
    <div class="ts-notes">
      <ul>
        <li><sup>(1)</sup> Moyenne généralement constatée par nos clients</li>
        <li><sup>(2)</sup> la disponibilité effective est soumise à aléa et n’est pas contractuelle.</li>
      </ul>
      <p class="ts-ref">Se reporter à la notice de l’offre sur http://www.cogidis pour plus de détails.</p>
    </div>
  </div>

  <footer class="ts-foot">
    9 rue des vieilles granges - 78410 Aubergenville – Téléphone : 01 80 82 60 41 - Email : <a href="mailto:contact@cogidis.com">contact@cogidis.com</a> - Site web : <a href="{{BASE}}/">www.cogidis.com</a>
  </footer>
</div>
HTML
];
