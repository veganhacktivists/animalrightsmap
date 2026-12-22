<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">

  <script defer src="https://analytics.veganhacktivists.org/script.js" data-website-id="08a08d52-88f1-436d-b0d2-9b5f16da0108"></script>

  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Animal Rights Activism Map - The largest map of animal rights organization groups!</title>
  <meta name="description" content="Browse the largest collection of animal rights activist groups from around the world, all in one single map. Find a local group near you or submit your own — a free tool by the Vegan Hacktivists.">
  <link rel="canonical" href="https://animalrightsmap.org/">

  <meta property="og:type" content="website">
  <meta property="og:url" content="https://animalrightsmap.org/">
  <meta property="og:title" content="Animal Rights Activism Map">
  <meta property="og:description" content="Browse the largest collection of animal rights activist groups from around the world, all in one single map.">
  <meta property="og:image" content="https://animalrightsmap.org/logo.png">
  <meta name="twitter:card" content="summary">

  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "WebSite",
    "name": "Animal Rights Map",
    "url": "https://animalrightsmap.org/",
    "description": "The largest map of animal rights activist groups from around the world.",
    "publisher": {
      "@type": "Organization",
      "name": "Vegan Hacktivists",
      "url": "https://veganhacktivists.org/"
    }
  }
  </script>

  <link rel="shortcut icon" href="favicon.ico" />

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&display=swap">

  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.2/css/all.css"
      integrity="sha384-fnmOCqbTlWIlj8LyTjo7mOUStjsKC4pOpQbqyi7RrhN7udi9RwhKkMHpvLbHG9Sr" crossorigin="anonymous">

  <script src="https://unpkg.com/axios@0.21.4/dist/axios.min.js"
      integrity="sha256-DVQ37PYX3vJRSJgdfRDBKog6O3HoUVA812fyGtiutRU="
      crossorigin=""></script>
  <script src="https://unpkg.com/sweetalert2@11.1.6/dist/sweetalert2.all.min.js"
      integrity="sha256-rchCQnaUfNYpykQA/4sXEQNe7eOSc8mmoGauwzRfqHQ="
      crossorigin=""></script>

  <link rel="stylesheet" href="/main.css" />
  <script src="/index.js"></script>
</head>

<body>
  <div class="sidebar" style="background-color: #272525;overflow-x: hidden; /* Hide horizontal scrollbar */">
    <h1 style="margin: 0;"><img src="/logo.png" alt="Animal Rights Map" style="display: block;width: 100%;"></h1>

    <div class="sidebarlinks">
      <a href="https://animalrightsmap.org">Home</a>
      <button style="font-size: 18px;" onClick="openGroupSubmissionModal()">Submit a group</button>
      <a href="https://veganhacktivists.org/donate" target="_blank" style="padding: 10px 16px 12px 16px;">♡ Donate</a>
    </div>

    <p style="padding: 13px;color: white;line-height: 27px;text-align:center;">Browse the largest collection of animal rights activist groups from around the world, all in one single map! </p>

    <div class="footer"><center>
      <a href="https://veganhacktivists.org/" target="_blank" style="padding: 0px 16px 5px 16px;background-color: #272525;"><img src="/vh-logo.png" alt="Vegan Hacktivists" style="padding-top: 10px;width: 120px;"></a>

      <p style="background-color: #272525 !important; line-height: 15px;color: white;">Built by <a href="https://veganhacktivists.org/" style="background-color: #272525;color: white;" target="_blank"><u>Vegan Hacktivists</u></a></p>

      <a href="https://www.instagram.com/veganhacktivists/" target="_blank" style="display: contents;"><i class="fab fa-instagram" style="font-size:30px;padding-right: 10px;padding-bottom: 20px;"></i></a>

      <a href="https://veganhacktivists.org/donate" target="_blank" style="display: contents;"><i class="fas fa-heart" style="font-size:30px;padding-right: 10px;padding-bottom: 20px;"></i></a>
      </center>
    </div>

  </div>

  <div class="content" style="padding:0px;overflow:hidden">
    <iframe id="umap" title="Map of animal rights groups" width="100%" height="300px" frameborder="0" allowfullscreen allow="geolocation" src="https://umap.openstreetmap.fr/en/map/animalrightsmap_1440245?scaleControl=false&miniMap=false&scrollWheelZoom=true&zoomControl=true&allowEdit=false&moreControl=false&searchControl=true&tilelayersControl=false&embedControl=false&printControl=false&datalayersControl=expanded&onLoadPanel=none&captionBar=false&fullscreenControl=false&locateControl=true&measureControl=false" style="overflow:hidden;height:100%;width:100%" height="100%" width="100%"></iframe>
  </div>

  <div class="footermobile" style="background-color: #272525;">
    <center>
      <a href="https://veganhacktivists.org/" target="_blank" style="padding: 0px 16px 5px 16px;background-color: #272525;"><img src="/vh-logo.png" alt="Vegan Hacktivists" style="padding-top: 10px;width: 120px;"></a>

      <p style="background-color: #272525 !important; line-height: 15px;color: white;">Built by <a href="https://veganhacktivists.org/" style="background-color: #272525;color:#fff;" target="_blank"><u>Vegan Hacktivists</u></a></p>

      <a href="https://www.instagram.com/veganhacktivists/" target="_blank" style="display: contents;color:#fff;"><i class="fab fa-instagram" style="font-size:30px;padding-right: 10px;padding-bottom: 20px;"></i></a>

      <a href="https://veganhacktivists.org/donate" target="_blank" style="display: contents;color:#fff;"><i class="fas fa-heart" style="font-size:30px;padding-right: 10px;padding-bottom: 20px;"></i></a>
    </center>
  </div>

  <template id="group-submission-modal">
    <swal-title>
      Submit a group
    </swal-title>
    <swal-button type="confirm">
      Submit group
    </swal-button>
    <swal-button type="cancel">
      Cancel
    </swal-button>
    <swal-html>
      <form id="group-submission-form">
        <input required type="text" id="name" class="swal2-input" placeholder="Your name" aria-label="Your name">
        <input required type="email" id="email" class="swal2-input" placeholder="Your email" aria-label="Your email">
        <input required type="text" id="group-names" class="swal2-input" placeholder="Group name(s)" aria-label="Group name(s)">
        <input required type="text" id="social-media-links" class="swal2-input" placeholder="Social media link(s)" aria-label="Social media link(s)">
        <input required type="text" id="regions" class="swal2-input" placeholder="City/Region(s)" aria-label="City/Region(s)">
        <textarea id="message" class="swal2-input" placeholder="Anything else?" aria-label="Anything else?"></textarea>
      </form>
    </swal-html>
  </template>

  <template id="group-submission-success">
    <swal-html>
      Thank you for your contribution! 💚
    </swal-html>
  </template>
</body>
</html>
