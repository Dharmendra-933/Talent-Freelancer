"""Notify Google of changes to public jobs. No credentials needed for a dry run."""
import json
import os
import re
import sys
import time
from pathlib import Path
from urllib.error import HTTPError
from urllib.request import Request, urlopen, build_opener, HTTPRedirectHandler

SITE = "https://talentfreelancer.com"
ENDPOINT = "https://indexing.googleapis.com/v3/urlNotifications:publish"
STATE = Path(".job-state.json")


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


def validated(data):
    if not isinstance(data, dict):
        raise ValueError("Unexpected feed")
    for url, digest in data.items():
        if not re.fullmatch(re.escape(SITE) + r"/job/[0-9]+(?:-[a-z0-9-]+)?", url):
            raise ValueError("Unexpected job URL")
        if not re.fullmatch(r"[a-f0-9]{64}", digest):
            raise ValueError("Unexpected fingerprint")
    return data


def changes(current, previous):
    for url in previous.keys() - current.keys():
        yield url, "URL_DELETED"
    for url, digest in current.items():
        if previous.get(url) != digest:
            yield url, "URL_UPDATED"


def removed(url):
    # Disappearing from the feed alone is insufficient proof of removal.
    try:
        with build_opener(NoRedirect).open(url, timeout=15) as response:
            return b'<meta name="robots" content="noindex,follow">' in response.read()
    except HTTPError as error:
        return error.code in (404, 410)


def main():
    for path in ["/job-feed.php", "/sitemap.php?format=job-changes"]:
        request = Request(SITE + path, headers={"Accept": "application/json",
            "User-Agent": "TalentFreelancer-JobSync/1.0", "Cache-Control": "no-cache"})
        try:
            with urlopen(request, timeout=30) as response:
                raw = response.read()
                if raw.lstrip().startswith(b"{"):
                    current = validated(json.loads(raw))
                    break
                print("Unexpected feed format", response.status, response.headers.get("Content-Type"), len(raw))
        except HTTPError as error:
            print("Feed unavailable", error.code)
        time.sleep(2)
    else:
        raise RuntimeError("No valid job feed. No notifications sent.")
    previous = validated(json.loads(STATE.read_text())) if STATE.exists() else {}
    pending = list(changes(current, previous))
    print(f"{len(current)} eligible jobs, {len(pending)} changes to check")
    if sys.argv[1:] != ["--publish"]:
        return
    token = os.environ["INDEX_TOKEN"]
    if not token:
        raise ValueError("No Google access token")
    for url, action in pending[:150]:
        if action == "URL_DELETED" and not removed(url):
            continue
        payload = json.dumps({"url": url, "type": action}).encode()
        request = Request(ENDPOINT, data=payload, headers={
            "Content-Type": "application/json", "Authorization": "Bearer " + token})
        try:
            response = build_opener(NoRedirect).open(request, timeout=30)
        except HTTPError as error:
            detail = error.read(8192)
            try:
                message = json.loads(detail)['error']['message']
            except (ValueError, TypeError, KeyError):
                message = error.reason
            raise RuntimeError(f"Indexing API {error.code} for {url}: {message}") from None
        with response as accepted:
            if accepted.status != 200:
                raise RuntimeError("Google did not accept the notification")
        if action == "URL_UPDATED":
            previous[url] = current[url]
        else:
            previous.pop(url)
        STATE.write_text(json.dumps(previous))
        print(action, url)
        time.sleep(0.5)


if __name__ == "__main__":
    main()
