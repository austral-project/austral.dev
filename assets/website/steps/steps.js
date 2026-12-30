/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";

/**
 * steps
 * The captures of the steps are stacked in a column that stays on the screen: the one of the step being read covers the
 * others.
 *
 * @param {boolean} isMoving
 *
 * @return {Function} back to the list of the small screens
 */
export default function steps(isMoving)
{
  const undo = [...document.querySelectorAll("[data-steps]")].map((section) => {
    const items = [...section.querySelectorAll("[data-step]")];
    const captures = items.map((item) => item.querySelector("[data-step-capture]"));
    const stage = document.createElement("div");
    stage.className = "steps-stage";
    stage.append(...captures);
    section.querySelector(".steps-body").append(stage);
    section.classList.add("is-staged");

    gsap.set(captures.slice(1), { clipPath: "inset(100% 0% 0% 0%)" });
    items.slice(1).forEach((item, index) => {
      const covered = captures[index].querySelector(".capture");
      const show = (isShown) => {
        const options = { duration: isMoving ? 0.9 : 0, ease: "expo.inOut", overwrite: "auto" };
        gsap.to(captures[index + 1], { clipPath: isShown ? "inset(0% 0% 0% 0%)" : "inset(100% 0% 0% 0%)", ...options });
        if (covered && isMoving)
        {
          gsap.to(covered, { yPercent: isShown ? -12 : 0, ...options });
        }
      };
      ScrollTrigger.create({ trigger: item, start: "top 55%", onEnter: () => show(true), onLeaveBack: () => show(false) });
    });

    return () => {
      items.forEach((item, index) => item.append(captures[index]));
      gsap.set(captures, { clearProps: "clipPath" });
      stage.remove();
      section.classList.remove("is-staged");
    };
  });
  ScrollTrigger.refresh();

  return () => undo.forEach((restore) => restore());
}
