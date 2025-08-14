<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <title>RandomProfil</title>
</head>
<body class="bg-[#F2F2F2] min-h-dvh">
  <main class="max-w-3xl mx-auto px-4 py-5">
    <div id="card" class="bg-white rounded-2xl shadow-lg overflow-hidden">
      <div id="skeleton" class="animate-pulse">
        <div class="h-40 bg-gray-100"></div>
        <div class="p-6 space-y-4">
          <div class="flex items-center gap-4">
            <div class="size-16 rounded-full bg-gray-200"></div>
            <div class="flex-1">
              <div class="h-4 bg-gray-200 rounded w-1/3 mb-2"></div>
              <div class="h-4 bg-gray-200 rounded w-1/4"></div>
            </div>
            <div class="hidden sm:flex gap-2">
              <div class="h-9 w-28 bg-gray-200 rounded"></div>
              <div class="h-9 w-28 bg-gray-200 rounded"></div>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
            <div class="h-16 bg-gray-100 rounded"></div>
            <div class="h-16 bg-gray-100 rounded"></div>
            <div class="h-16 bg-gray-100 rounded"></div>
            <div class="h-16 bg-gray-100 rounded"></div>
          </div>
        </div>
      </div>

      <div id="content" class="hidden"></div>

      <div id="error" class="hidden p-6">
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-700">
          Une erreur est survenue lors du chargement du profil. Réessaie plus tard.
        </div>
      </div>
    </div>
  </main>

  <script>
    const h = (str) => String(str ?? '').replace(/[&<>"']/g, s => ({
      '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
    }[s]));

    const formatDate = (iso) => {
      if (!iso) return '';
      const [y,m,d] = iso.split('-');
      return (y && m && d) ? `${d}/${m}/${y}` : iso;
    };

    const initials = (name) => (name || '?')
      .split(/\s+/).slice(0,2).map(p=>p[0]?.toUpperCase()||'').join('');

    const colorFromString = (s='') => {
      let hash=0; for (let i=0;i<s.length;i++) hash = s.charCodeAt(i) + ((hash<<5)-hash);
      const hue = Math.abs(hash)%360;
      return `hsl(${hue} 70% 92%)`;
    };

    const buildRow = (label, value) => `
      <div class="p-4 rounded-xl border border-gray-100 bg-gray-50">
        <div class="text-xs uppercase tracking-wide text-gray-500">${h(label)}</div>
        <div class="mt-1 font-medium text-gray-900 break-words">${value || '<span class="text-gray-400">—</span>'}</div>
      </div>
    `;

    function renderProfile(p) {
      const address = p.address || {};
      const name = p.name || `${p.firstName ?? ''} ${p.lastName ?? ''}`.trim();
      const avatarBg = colorFromString(name);

      const header = `
        <div class="relative">
          <div class="h-24 bg-gradient-to-r from-indigo-50 to-purple-50"></div>
          <div class="px-6">
            <div class="-mt-5 flex items-end gap-4">
              <div class="size-20 shrink-0 rounded-full ring-4 ring-white grid place-items-center"
                   style="background:${avatarBg}">
                <span class="text-xl font-semibold text-gray-800">${h(initials(name))}</span>
              </div>

              <div class="flex-1">
                <div class="flex flex-wrap items-center gap-2">
                  <h1 class="text-xl sm:text-2xl font-semibold text-gray-900">${h(name)}</h1>
                  ${p.jobtitle ? `<span class="inline-flex items-center rounded-full border px-2 py-0.5 text-xs bg-white">
                    ${h(p.jobtitle)} ${p.company ? `<span class="mx-1 text-gray-300">•</span> ${h(p.company)}` : ''}
                  </span>` : ''}
                </div>
                <div class="mt-1 text-sm text-gray-600">
                  ${h(address.city ?? '')}${address.city && (address.postalCode || address.postalcode) ? ', ' : ''}
                  ${h(address.postalCode ?? address.postalcode ?? '')}
                  ${address.city || address.postalCode || address.postalcode ? ' • ' : ''}${h(p.country ?? '')}
                </div>
              </div>

              <div class="hidden sm:flex gap-2">
                ${p.email ? `<a href="mailto:${h(p.email)}" class="inline-flex items-center gap-2 rounded-lg border px-3 h-9 text-sm hover:bg-gray-50">
                  <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25H4.5A2.25 2.25 0 0 1 2.25 17.25V6.75M21.75 6.75A2.25 2.25 0 0 0 19.5 4.5h-15A2.25 2.25 0 0 0 2.25 6.75m19.5 0-9.75 6.75L2.25 6.75"/></svg>
                  Email
                </a>` : ''}

                ${p.phone ? `<a href="tel:${h(p.phone).replace(/\s+/g,'')}" class="inline-flex items-center gap-2 rounded-lg border px-3 h-9 text-sm hover:bg-gray-50">
                  <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 6.75c0-1.243 1.007-2.25 2.25-2.25h2.1c.93 0 1.74.606 2.02 1.498l.74 2.36a2.25 2.25 0 0 1-.52 2.28l-1.21 1.21a15.7 15.7 0 0 0 6.79 6.79l1.21-1.21a2.25 2.25 0 0 1 2.28-.52l2.36.74a2.25 2.25 0 0 1 1.498 2.02v2.1c0 1.243-1.007 2.25-2.25 2.25h-.75C8.11 22.5 1.5 15.89 1.5 7.5v-.75Z"/></svg>
                  Appeler
                </a>` : ''}
              </div>
            </div>
          </div>
        </div>
      `;

      const grid = `
        <div class="p-6">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            ${buildRow('Âge', h(p.age ?? ''))}
            ${buildRow('Naissance', h(formatDate(p.birthday)))}
            ${buildRow('Genre', h(p.genre ?? ''))}
            ${buildRow('Identifiant', h(p.id ?? ''))}
            ${buildRow('Nom d’utilisateur', h(p.username ?? ''))}
            ${buildRow('Email', p.email ? `<a class="underline decoration-dotted" href="mailto:${h(p.email)}">${h(p.email)}</a>` : '')}
            ${buildRow('Téléphone', p.phone ? `<a class="underline decoration-dotted" href="tel:${h(p.phone).replace(/\s+/g,'')}">${h(p.phone)}</a>` : '')}
            ${buildRow('Adresse', h([address.street, address.postalCode ?? address.postalcode, address.city].filter(Boolean).join(' • ')))}
            ${buildRow('Pays', h(p.country ?? ''))}
            ${buildRow('Entreprise', h(p.company ?? ''))}
            ${buildRow('Poste', h(p.jobTitle ?? ''))}
            ${buildRow('Prénom/Nom', h(`${p.firstName ?? ''} ${p.lastName ?? ''}`.trim()))}
          </div>

          <div class="mt-6 flex flex-wrap gap-2">
            <button id="copyJson" class="inline-flex items-center gap-2 rounded-lg border px-3 h-10 text-sm hover:bg-gray-50">
              Copier le JSON
            </button>

            <button id="refresh" class="inline-flex items-center gap-2 rounded-lg border px-3 h-10 text-sm hover:bg-gray-50">
              Recharger
            </button>
          </div>
        </div>
      `;

      $("#content").html(header + grid);
      $("#skeleton").addClass("hidden");
      $("#content").removeClass("hidden");

      $("#copyJson").on("click", async () => {
        try {
          await navigator.clipboard.writeText(JSON.stringify(p, null, 2));
          toast("Profil copié en JSON.");
        } catch {
          toast("Impossible de copier.", true);
        }
      });

      $("#refresh").on("click", () => window.location.reload());
    }

    function toast(msg, danger=false){
      const el = $(`
        <div class="fixed bottom-4 left-1/2 -translate-x-1/2 z-50">
          <div class="rounded-xl px-4 py-2 shadow-lg ${danger?'bg-red-600 text-white':'bg-gray-900 text-white'}">${h(msg)}</div>
        </div>
      `);
      $('body').append(el);
      setTimeout(()=>el.fadeOut(250, ()=>el.remove()), 1600);
    }

    $.ajax({
      type: "GET",
      url: "api.php?limit=1&random=true",
      cache: false,
      dataType: "text",
      success: function (data) {
        try {
          const parsed = (typeof data === "string") ? JSON.parse(data)['data'][0] : data;
          console.log(parsed);
          renderProfile(parsed);
        } catch (e) {
          if (typeof data === 'object' && data !== null) {
            renderProfile(data);
          } else {
            console.error("JSON parse error:", e, data);
            $("#skeleton").addClass("hidden");
            $("#error").removeClass("hidden");
          }
        }
      },
      error: function () {
        $("#skeleton").addClass("hidden");
        $("#error").removeClass("hidden");
      },
    });
  </script>
</body>
</html>
