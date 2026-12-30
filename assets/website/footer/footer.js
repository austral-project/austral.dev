/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { gsap } from "gsap";
import { SplitText } from "gsap/SplitText";

/**
 * footer
 * The name comes up letter by letter at the end of the page.
 *
 * @return {void}
 */
export default function footer()
{
  const name = document.querySelector("[data-footer-name]");
  if (!name)
  {
    return;
  }
  gsap.from(SplitText.create(name, { type: "chars", aria: "none" }).chars, {
    yPercent: 100,
    duration: 1.2,
    ease: "expo.out",
    stagger: 0.06,
    scrollTrigger: { trigger: name, start: "top 96%", once: true }
  });
}
