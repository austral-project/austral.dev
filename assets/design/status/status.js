/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * say
 * A message for the screen readers, in a hidden element aria-live="polite". The status is a new element each time: Orca does not
 * read a text changed in the same one.
 *
 * @param {HTMLElement} region
 * @param {string}      text   empty: nothing is said
 *
 * @return {void}
 */
export default function say(region, text)
{
  if (region.textContent === text)
  {
    return;
  }
  const status = document.createElement("p");
  status.setAttribute("role", "status");
  status.textContent = text;
  region.replaceChildren(...(text === "" ? [] : [status]));
}
