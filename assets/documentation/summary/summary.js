/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * summary
 * Marks the title being read in the summary of the page.
 *
 * @return {Function|null} stops it
 */
export default function summary()
{
  const links = [...document.querySelectorAll("[data-summary] a")];
  const titles = links.map((link) => document.getElementById(decodeURIComponent(link.hash.slice(1))));
  if (links.length === 0)
  {
    return null;
  }

  const update = () => {
    const isAtEnd = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
    const next = titles.findIndex((title) => title !== null && title.getBoundingClientRect().top > 120);
    const current = isAtEnd || next === -1 ? links.length - 1 : next - 1;
    links.forEach((link, index) => {
      link.classList.toggle("current", index === current);
      index === current ? link.setAttribute("aria-current", "location") : link.removeAttribute("aria-current");
    });
  };
  let isWaiting = false;
  const scroll = () => {
    if (!isWaiting)
    {
      isWaiting = true;
      requestAnimationFrame(() => {
        isWaiting = false;
        update();
      });
    }
  };
  window.addEventListener("scroll", scroll, { passive: true });
  update();

  return () => window.removeEventListener("scroll", scroll);
}
