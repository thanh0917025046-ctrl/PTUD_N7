import os
import runpy
import sys

# Windows Python in this runtime does not expose os.fchmod; these workbook
# formatting utilities use it only to copy temporary-file permissions.
if not hasattr(os, "fchmod"):
    os.fchmod = lambda fd, mode: None

script = sys.argv[1]
sys.argv = sys.argv[1:]
runpy.run_path(script, run_name="__main__")
