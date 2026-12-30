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
 * conversation
 * The messages arrive one after the other, once. The AI writes before it answers.
 *
 * @return {void}
 */
export default function conversation()
{
  document.querySelectorAll("[data-conversation]").forEach((list) => {
    const timeline = gsap.timeline({ delay: 0.6, scrollTrigger: { trigger: list, start: "top 72%", once: true } });
    [...list.children].forEach((message) => {
      const isAnswer = message.classList.contains("message-assistant");
      message.classList.toggle("is-writing", isAnswer);
      timeline.from(message, {
        y: 24,
        scale: 0.92,
        opacity: 0,
        transformOrigin: message.classList.contains("message-user") ? "100% 100%" : "0% 100%",
        duration: 0.6,
        ease: "back.out(1.6)",
        clearProps: "all"
      }, "+=0.1");
      if (isAnswer)
      {
        timeline.call(() => message.classList.remove("is-writing"), [], "+=0.8");
      }
    });
  });
}
