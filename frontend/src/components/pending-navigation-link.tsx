"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import type {
  ComponentProps,
  KeyboardEventHandler,
  MouseEvent,
  MouseEventHandler,
  ReactNode,
} from "react";

import { LoadingOverlay } from "@/components/loading-overlay";
import {
  isPlainPrimaryClick,
  runAfterPendingStatePaint,
  usePendingActionState,
} from "@/components/pending-action-state";

type PendingNavigationLinkProps = Readonly<
  Omit<
    ComponentProps<typeof Link>,
    | "aria-busy"
    | "aria-disabled"
    | "children"
    | "href"
    | "onClick"
    | "onKeyDown"
    | "onNavigate"
    | "replace"
  > & {
    children: ReactNode;
    href: string;
    loadingDescription: string;
    loadingTitle: string;
    onClick?: MouseEventHandler<HTMLAnchorElement>;
    onKeyDown?: KeyboardEventHandler<HTMLAnchorElement>;
    pendingLabel: string;
  }
>;

export function PendingNavigationLink({
  children,
  href,
  loadingDescription,
  loadingTitle,
  onClick,
  onKeyDown,
  pendingLabel,
  scroll,
  ...linkProps
}: PendingNavigationLinkProps) {
  const router = useRouter();
  const { pending, start } = usePendingActionState();

  function handleClick(event: MouseEvent<HTMLAnchorElement>) {
    onClick?.(event);
    if (
      event.defaultPrevented ||
      !isPlainPrimaryClick(event) ||
      opensOutsideCurrentBrowsingContext(event.currentTarget)
    ) {
      return;
    }

    event.preventDefault();
    if (!start()) {
      return;
    }

    runAfterPendingStatePaint(() => {
      const options = scroll === undefined ? undefined : { scroll };
      router.push(href, options);
    });
  }

  return (
    <>
      <Link
        {...linkProps}
        aria-busy={pending}
        aria-disabled={pending}
        href={href}
        onClick={handleClick}
        onKeyDown={(event) => {
          onKeyDown?.(event);
          if (
            !event.defaultPrevented &&
            pending &&
            (event.key === "Enter" || event.key === " ")
          ) {
            event.preventDefault();
          }
        }}
        scroll={scroll}
      >
        {pending ? pendingLabel : children}
      </Link>
      {pending ? (
        <LoadingOverlay
          description={loadingDescription}
          title={loadingTitle}
        />
      ) : null}
    </>
  );
}

function opensOutsideCurrentBrowsingContext(link: HTMLAnchorElement): boolean {
  return (
    link.hasAttribute("download") ||
    (link.target !== "" && link.target.toLowerCase() !== "_self")
  );
}
