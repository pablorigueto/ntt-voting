"use client";

import { useLayoutEffect, useRef } from "react";
import { createPortal } from "react-dom";

import {
  LoadingFeedback,
  type LoadingFeedbackProps,
} from "@/components/loading-feedback";

type LoadingOverlayProps = Omit<
  LoadingFeedbackProps,
  "containerRef" | "presentation"
>;

export function LoadingOverlay(props: LoadingOverlayProps) {
  const overlay = useRef<HTMLDivElement>(null);

  useLayoutEffect(() => {
    const overlayElement = overlay.current;
    if (!overlayElement) {
      return;
    }

    const previousFocus = document.activeElement;
    const locationAtMount = window.location.href;
    const siblings = Array.from(document.body.children)
      .filter((element): element is HTMLElement => (
        element instanceof HTMLElement && element !== overlayElement
      ))
      .map((element) => ({
        element,
        wasInert: element.hasAttribute("inert"),
      }));

    for (const sibling of siblings) {
      sibling.element.setAttribute("inert", "");
    }
    overlayElement.focus({ preventScroll: true });

    return () => {
      for (const sibling of siblings) {
        if (!sibling.wasInert) {
          sibling.element.removeAttribute("inert");
        }
      }

      if (
        window.location.href === locationAtMount &&
        previousFocus instanceof HTMLElement &&
        previousFocus.isConnected
      ) {
        previousFocus.focus({ preventScroll: true });
      }
    };
  }, []);

  if (typeof document === "undefined") {
    return null;
  }

  return createPortal(
    <LoadingFeedback {...props} containerRef={overlay} />,
    document.body,
  );
}
