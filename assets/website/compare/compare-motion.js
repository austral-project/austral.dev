/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { gsap } from "gsap";

/**
 * compareMotion
 * The slider goes to the middle by itself, once: the visitor sees that it moves.
 *
 * @return {void}
 */
export default function compareMotion()
{
  document.querySelectorAll("[data-compare]").forEach((element) => {
    const range = element.querySelector("[data-compare-range]");
    const slider = { position: 100 };
    const show = () => element.style.setProperty("--position", `${slider.position}%`);
    show();
    const tween = gsap.to(slider, {
      position: 50,
      duration: 1.8,
      ease: "expo.inOut",
      onUpdate: show,
      scrollTrigger: { trigger: element, start: "top 55%", once: true }
    });
    range.addEventListener("input", () => {
      tween.scrollTrigger?.kill();
      tween.kill();
    }, { once: true });
  });
}
