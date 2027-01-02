"""Render the documentation-only GPS ingestion sequence diagram.
Run from any directory with Python and matplotlib installed.
"""
from pathlib import Path
import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
from matplotlib.patches import FancyBboxPatch

BG = "#F8FAFC"
INK = "#183542"
EDGE = "#607D89"
TEAL = "#107B7C"
BLUE = "#496CA7"
fig, ax = plt.subplots(figsize=(13.4, 10), dpi=160)
fig.patch.set_facecolor(BG)
ax.set_facecolor(BG)
ax.set_xlim(-0.55, 13.0)
ax.set_ylim(12.1, -0.48)
ax.axis("off")
xs = [0.8, 3.55, 6.25, 9.0, 11.65]

ax.text(-0.25, -0.05, "FleetTrack  |  GPS ingestion sequence", color=INK,
        fontsize=22, weight="bold", va="center")
ax.text(-0.25, 0.35, "Single accepted ping · simplified success path", color=EDGE, fontsize=12)

for x, lab, color in zip(xs, ["GPS simulator", "PingController\n+ device auth", "PingService\n+ business services", "SQL database", "RedisCache"],
                         ["#FFFFFF", "#E6F5F3", "#E9F0FF", "#E9F0FF", "#FDECEC"]):
    ax.add_patch(FancyBboxPatch((x-1.08, 0.65), 2.16, 0.76, boxstyle="round,pad=0.03,rounding_size=0.12",
                                edgecolor="#A1B7BE", facecolor=color, linewidth=1.2, zorder=3))
    ax.text(x, 1.03, lab, ha="center", va="center", color=INK, fontsize=11, weight="medium", zorder=4)
    ax.plot([x,x], [1.42, 10.50], color="#9BAEB4", linestyle=(0,(4,4)), linewidth=1.05, zorder=0)


def arrow(i, j, y, label, response=False, color=EDGE):
    left, right = xs[i], xs[j]
    ax.annotate("", xy=(right, y), xytext=(left, y), arrowprops=dict(
        arrowstyle="-|>", color=color, lw=1.45, shrinkA=0, shrinkB=0,
        linestyle="--" if response else "-"), zorder=3)
    ax.text((left+right)/2, y-0.16, label, fontsize=10.3, color=INK,
            ha="center", va="bottom", bbox=dict(facecolor=BG, edgecolor="none", pad=1.6), zorder=4)


def band(y0, y1, color, title):
    ax.add_patch(FancyBboxPatch((5.02, y0), 5.15, y1-y0,
                                boxstyle="round,pad=0.05,rounding_size=0.09",
                                facecolor=color, edgecolor="#B9C8DE", linewidth=1.0, zorder=-1))
    ax.text(5.13, y0+0.20, title, fontsize=10, color=BLUE, weight="bold", ha="left", va="center")


arrow(0, 1, 2.03, "POST /api/v1/ping", color=TEAL)
arrow(1, 3, 2.76, "Authenticate key, check active device / vehicle and rate limit")
arrow(3, 1, 3.35, "Authorized device", response=True)
arrow(1, 2, 4.07, "Validate / normalize UTC")
arrow(2, 1, 4.56, "Validated reading", response=True)
arrow(1, 2, 5.22, "Ingest reading")
band(5.48, 8.80, "#EAF1FD", "Database transaction")
arrow(2, 3, 6.26, "BEGIN; lock vehicle", color=BLUE)
arrow(2, 3, 6.94, "INSERT ping history", color=BLUE)
arrow(2, 3, 7.62, "If latest: trip / state / alerts", color=BLUE)
arrow(2, 3, 8.31, "Update last seen; COMMIT", color=BLUE)
arrow(2, 1, 9.12, "Stored result", response=True)
arrow(1, 4, 9.85, "Best-effort live-cache invalidation")
arrow(1, 0, 10.49, "201 Created", response=True, color=TEAL)

ax.add_patch(FancyBboxPatch((-0.27,10.87), 13.0, 0.91, boxstyle="round,pad=0.04,rounding_size=0.10",
                            facecolor="#FFFFFF", edgecolor="#B0C4C9", linewidth=1.0))
ax.text(-0.08,11.08, "Other outcomes", fontsize=10.8, weight="bold", color=INK, va="center")
ax.text(-0.08,11.38, "Invalid key / vehicle / payload or rate limit → reject before ingestion.  Duplicate → rollback + 200; no cache invalidation.",
        fontsize=10.0, color=INK, va="center")
ax.text(-0.08,11.63, "Delayed valid ping → retain history and last-seen update, but do not regress live state, trips or alerts.",
        fontsize=10.0, color=INK, va="center")
fig.subplots_adjust(left=0.025, right=0.975, top=0.975, bottom=0.025)
fig.savefig(Path(__file__).resolve().parents[1] / "gps-sequence.png", facecolor=BG)
