/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { DomEventManager, Hook, RequestHook } from "@austral/design";

/**
 * currentPath
 *
 * @return {string}
 */
const currentPath = () => window.location.pathname + window.location.search;

/**
 * navigation
 * The links to the other pages of the site are loaded by the module ReloadTrigger of the design system. This script gives it
 * the links of the content, and leaves the errors 4xx to the browser.
 *
 * @return {void}
 */
export default function navigation()
{
  Hook.register("page.init.start", () => prepare(document));
  // Page not found, access refused...: the page of the server, as without AJAX
  RequestHook.register("request.response", ({ request, fetchResponse }) => {
    if (fetchResponse.status < 400 || fetchResponse.status >= 500)
    {
      return undefined;
    }
    window.location.assign(request.url);

    return false;
  });
}

/**
 * prepare
 * Only the links to a page of the site, in the same language, are loaded in AJAX.
 *
 * @param {ParentNode} root
 *
 * @return {void}
 */
export function prepare(root)
{
  const language = `/${document.documentElement.lang}`;
  root.querySelectorAll("a[href]").forEach((link) => {
    const isPage = link.origin === window.location.origin && (link.pathname === language || link.pathname.startsWith(`${language}/`));
    const isAnchor = link.hash !== "" && link.pathname + link.search === currentPath();
    const isLoaded = isPage && !isAnchor && !link.hasAttribute("download") && !link.hasAttribute("data-modal-open") && link.target !== "_blank";
    link.toggleAttribute("data-reload-trigger", isLoaded);
  });
}

/**
 * refresh
 * Links added by a script.
 *
 * @param {ParentNode} root
 *
 * @return {void}
 */
export function refresh(root)
{
  prepare(root);
  DomEventManager.dispatch("reload-trigger::load");
}
