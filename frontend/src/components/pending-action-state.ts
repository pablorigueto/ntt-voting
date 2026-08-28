"use client";

import type { MouseEvent } from "react";
import { useCallback, useEffect, useRef, useState } from "react";

export function usePendingActionState() {
  const actionLock = useRef(false);
  const [pending, setPending] = useState(false);

  const reset = useCallback(() => {
    actionLock.current = false;
    setPending(false);
  }, []);

  useEffect(() => {
    function resetAfterHistoryRestore(event: PageTransitionEvent) {
      if (event.persisted) {
        reset();
      }
    }

    window.addEventListener("pageshow", resetAfterHistoryRestore);
    return () => window.removeEventListener("pageshow", resetAfterHistoryRestore);
  }, [reset]);

  function start(): boolean {
    if (actionLock.current) {
      return false;
    }

    actionLock.current = true;
    setPending(true);
    return true;
  }

  return { pending, start };
}

export function isPlainPrimaryClick(
  event: MouseEvent<HTMLAnchorElement>,
): boolean {
  return (
    event.button === 0 &&
    !event.altKey &&
    !event.ctrlKey &&
    !event.metaKey &&
    !event.shiftKey
  );
}

export function runAfterPendingStatePaint(action: () => void) {
  window.requestAnimationFrame(() => {
    window.setTimeout(action, 0);
  });
}
