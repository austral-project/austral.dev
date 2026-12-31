/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * compare
 * The slider uncovers the second capture, and the screen readers say the part of each one. Without JavaScript, both are half
 * shown.
 *
 * @return {void}
 */
export default function compare()
{
  document.querySelectorAll("[data-compare]").forEach((element) => {
    const range = element.querySelector("[data-compare-range]");
    range.addEventListener("input", () => {
      element.style.setProperty("--position", `${range.value}%`);
      range.setAttribute("aria-valuetext", range.dataset.text.replace("%first%", range.value).replace("%second%", 100 - range.value));
    });
  });
}
