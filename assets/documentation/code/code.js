/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import highlight from "highlight.js/lib/core";
import bash from "highlight.js/lib/languages/bash";
import css from "highlight.js/lib/languages/css";
import diff from "highlight.js/lib/languages/diff";
import dockerfile from "highlight.js/lib/languages/dockerfile";
import ini from "highlight.js/lib/languages/ini";
import javascript from "highlight.js/lib/languages/javascript";
import json from "highlight.js/lib/languages/json";
import markdown from "highlight.js/lib/languages/markdown";
import nginx from "highlight.js/lib/languages/nginx";
import php from "highlight.js/lib/languages/php";
import scss from "highlight.js/lib/languages/scss";
import sql from "highlight.js/lib/languages/sql";
import twig from "highlight.js/lib/languages/twig";
import xml from "highlight.js/lib/languages/xml";
import yaml from "highlight.js/lib/languages/yaml";

// Languages of the block "Code" (Austral\ContentBlockBundle\Value\Code::LANGUAGES), by the one that colors them
const LANGUAGES = {
  bash, css, diff, dockerfile, dotenv: ini, html: xml, ini, js: javascript, json, markdown, nginx, php, scss, sql, twig, xml, yaml
};

/**
 * code
 * The colors of the extracts of code, and the text copied by their button.
 *
 * @return {void}
 */
export default function code()
{
  const blocks = document.querySelectorAll("[data-code]");
  if (blocks.length === 0)
  {
    return;
  }
  Object.entries({ javascript, ...LANGUAGES }).forEach(([name, language]) => highlight.registerLanguage(name, language));

  blocks.forEach((block) => {
    const element = block.querySelector("code");
    const text = element.textContent;
    const language = element.className.replace("language-", "");
    if (language in LANGUAGES)
    {
      element.innerHTML = highlight.highlight(text, { language: language, ignoreIllegals: true }).value;
    }

    // Component clipboard of the design system, started after this script
    const button = block.querySelector(".code-copy");
    button.dataset.clipboard = "";
    button.dataset.clipboardValue = text;
    button.hidden = false;
  });
}
