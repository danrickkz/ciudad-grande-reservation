<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Page not found</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600&display=swap" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <style type="text/tailwindcss">
    @theme {
      --font-display: "Outfit", ui-sans-serif, system-ui, sans-serif;
    }
  </style>
</head>
<body class="bg-[#232323] text-neutral-400">

  <main class="relative grid min-h-screen place-items-center overflow-hidden px-6 py-16">

    <!-- Giant background number -->
    <p class="pointer-events-none absolute inset-x-0 top-1/2 -translate-y-[58%] select-none text-center font-display text-[min(52vw,42rem)] font-semibold leading-none text-[#2a2a2a]" aria-hidden="true">404</p>

    <!-- Message -->
    <div class="relative z-10 mx-auto mt-24 max-w-xl text-center">
      <h1 class="font-display text-4xl font-medium text-neutral-200 sm:text-5xl">Nothing to see here</h1>
      <p class="mt-8 text-lg/8 text-neutral-500">
        Page you are trying to open does not exist. You may have mistyped the address, or the page has been moved to another URL. If you think this is an error contact support.
      </p>
      <a href="<?= url('/') ?>" class="mt-10 inline-flex h-12 items-center rounded-md bg-blue-600 px-6 text-base font-semibold text-white hover:bg-blue-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-400">
        Take me back to home page
      </a>
    </div>
  </main>
</body>
</html>