import io
import json
import runpy
from pathlib import Path
from unittest.mock import patch, MagicMock

api = runpy.run_path(str(Path(__file__).with_name("index-jobs.py")))
url = api["SITE"] + "/job/17-example"
old = {url: "a"*64}
new = {url: "b"*64}
changes = api["changes"]
assert not list(changes(old, old))
assert list(changes(new, old)) == [(url, "URL_UPDATED")]
assert list(changes({}, old)) == [(url, "URL_DELETED")]
try:
    api["validated"]({api["SITE"] + "/login.php": "a"*64})
    raise AssertionError("invalid URL accepted")
except ValueError:
    pass
for feed, confirmed, expected in [(new, False, 1), ({}, False, 0), ({}, True, 1)]:
    state = MagicMock()
    state.read_text.return_value = json.dumps(old)
    opener = MagicMock()
    opener.return_value.open.return_value.__enter__.return_value.status = 200
    main = api["main"]
    with patch.dict(main.__globals__, STATE=state, urlopen=lambda *a, **kw: io.BytesIO(json.dumps(feed).encode()),
                    build_opener=opener, removed=lambda u: confirmed), patch("sys.argv", ["test", "--publish"]), patch.dict("os.environ", INDEX_TOKEN="test"):
        main()
        assert opener.return_value.open.call_count == expected
        assert state.write_text.call_count == expected
print("Mock indexing tests passed")
