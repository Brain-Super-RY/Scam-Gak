import re
import subprocess

css_to_append = """
/* Exact Bento Grid & Console Styles from Figma Lux Civic */
.bento-grid {
  display: grid;
  grid-template-columns: minmax(0, 800px) minmax(0, 1fr);
  gap: 24px;
  align-items: start;
  width: 100%;
  margin-bottom: 24px;
}
.bento-main {
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
}
.hero-intro {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.hero-intro h1 {
  font-size: 42px;
  font-weight: 700;
  color: var(--color-text);
  line-height: 48px;
  letter-spacing: -1.26px;
  margin: 6px 0 2px;
}
.hero-intro .lead {
  font-size: 16px;
  color: var(--color-text-muted);
  line-height: 25.6px;
  max-width: 672px;
}

/* Victim Fast-Track Banner */
.victim-callout {
  background: var(--color-card);
  border: 1px solid var(--color-border);
  border-radius: 8px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 24px;
  margin-bottom: 24px;
}
.victim-callout-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  gap: 16px;
}
.victim-callout-left {
  display: flex;
  align-items: center;
  gap: 16px;
  flex: 1;
}
.victim-callout-icon {
  width: 48px;
  height: 48px;
  background: #ffdadb;
  border-radius: 8px;
  border: 1px solid var(--color-border);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #b80938;
  flex: none;
}
.victim-callout-meta {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 4px;
}
.victim-callout-badge {
  padding: 2px 10px;
  background: rgba(255, 251, 255, 0.2);
  border-radius: 12px;
  border: 1px solid var(--color-border);
  font-size: 11px;
  font-weight: 700;
  color: #b80938;
  letter-spacing: 0.55px;
}
.victim-callout-sub {
  font-family: var(--font-mono);
  font-size: 12px;
  font-weight: 500;
  color: #283044;
  letter-spacing: 0.48px;
  opacity: 0.85;
}
.victim-callout h2 {
  font-size: 18px;
  font-weight: 700;
  color: var(--color-text);
  line-height: 24px;
  letter-spacing: -0.45px;
  margin: 0 0 2px;
}
.victim-callout-desc {
  font-size: 13px;
  color: var(--color-text-muted);
  margin: 0;
  line-height: 18px;
  letter-spacing: 0.06px;
}
.victim-callout-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: none;
}
.victim-callout-btn {
  padding: 12px 24px;
  background: var(--color-card);
  border-radius: 4px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  font-size: 15px;
  font-weight: 600;
  border: 1px solid var(--color-border);
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 48px;
  text-decoration: none;
}
.link-button--danger.victim-callout-btn {
  color: #b80938;
}

/* Inspection Console & Textarea Box */
.check-card {
  background: var(--color-card);
  border: 1px solid var(--color-border);
  border-radius: 8px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.field-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  margin-bottom: 4px;
}
.field-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
  color: var(--color-text);
  margin: 0;
}
.privacy-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 10px;
  background: rgba(146, 245, 164, 0.3);
  border-radius: 12px;
  border: 1px solid rgba(219, 194, 176, 0.2);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  color: #006d30;
  font-size: 11px;
  font-weight: 700;
  font-family: var(--font-mono);
  letter-spacing: 0.55px;
}
.console-textarea-wrap {
  background: var(--color-surface);
  border-radius: 8px;
  border: 1px solid var(--color-border);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.console-textarea-inner textarea {
  background: var(--color-card);
  border: 0;
  outline: 0;
  padding: 20px;
  font-size: 16px;
  color: var(--color-text);
  line-height: 25.6px;
  min-height: 170px;
  width: 100%;
  resize: vertical;
  display: block;
}
.console-textarea-footer {
  background: rgba(226, 231, 255, 0.6);
  padding: 12px 20px;
  border-top: 1px solid rgba(219, 194, 176, 0.2);
  border-radius: 0 0 8px 8px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.console-status-text {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: var(--color-text-muted);
  font-family: var(--font-mono);
}
.console-status-pill {
  font-family: var(--font-sans);
  font-size: 11px;
  font-weight: 700;
  color: #8b8b8b;
  letter-spacing: 0.66px;
}
.console-action-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 4px;
  gap: 12px;
  width: 100%;
}
.btn--ocr {
  background: #eaedff;
  border-radius: 4px;
  border: 1px solid rgba(219, 194, 176, 0.2);
  padding: 12px 16px;
  color: var(--color-text);
  font-size: 14px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 48px;
  cursor: pointer;
}
.btn--hero-inspect {
  height: 50px;
  min-height: 50px;
  padding: 0 32px;
  background: #8d4b00;
  border-radius: 4px;
  color: #ffffff;
  font-size: 15px;
  font-weight: 600;
  letter-spacing: 0.38px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  border: 0;
  cursor: pointer;
}
.btn--hero-inspect:hover {
  background: #703b00;
}

/* Sample Section */
.sample-section {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding-top: 8px;
}
.sample-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
}
.sample-title-group {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.sample-label {
  font-size: 11px;
  font-weight: 700;
  color: var(--color-text-muted);
  letter-spacing: 0.55px;
}
.sample-hint {
  font-size: 12px;
  font-weight: 500;
  color: var(--color-text-muted);
  font-family: var(--font-mono);
}
.sample-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.chip {
  background: #eaedff;
  border-radius: 12px;
  border: 1px solid rgba(219, 194, 176, 0.3);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 6px 12px;
  font-size: 12px;
  font-weight: 500;
  color: var(--color-text);
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 48px;
  cursor: pointer;
}
.chip--safe {
  background: rgba(146, 245, 164, 0.3);
  color: #006d30;
  font-weight: 600;
}
.chip-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex: none;
}
.chip-dot--danger { background: #b80938; }
.chip-dot--warn { background: #8d4b00; }
.chip-dot--safe { background: #006d30; }

/* Trust Banner */
.trust-banner {
  background: var(--color-surface);
  border: 1px solid rgba(219, 194, 176, 0.2);
  border-radius: 4px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 10px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-top: 8px;
}
.trust-banner-content {
  display: flex;
  align-items: center;
  gap: 8px;
}
.trust-badge {
  font-size: 11px;
  font-weight: 700;
  color: var(--color-text);
  letter-spacing: 0.55px;
}
.trust-desc {
  font-size: 13px;
  color: var(--color-text-muted);
  margin: 0;
  line-height: 18px;
}
.trust-banner-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.trust-pdp-pill {
  background: #dae2fd;
  border-radius: 12px;
  border: 1px solid rgba(219, 194, 176, 0.2);
  padding: 2px 10px;
  font-size: 11px;
  font-weight: 700;
  color: var(--color-text);
  font-family: var(--font-mono);
}

/* Right Column Cards (Bento Side) */
.bento-side {
  display: flex;
  flex-direction: column;
  gap: 16px;
  flex: 1;
  min-width: 0;
}
.bento-card {
  background: var(--color-card);
  border-radius: 8px;
  border: 1px solid var(--color-border);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.bento-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
}
.bento-card-title {
  font-size: 13px;
  font-weight: 700;
  color: rgba(85, 67, 54, 0.7);
  letter-spacing: 0.65px;
  margin: 0;
}
.badge--high {
  background: #ffdadb;
  border-radius: 12px;
  border: 1px solid rgba(219, 194, 176, 0.2);
  padding: 2px 10px;
  color: #b80938;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.55px;
}
.bento-card-stat-lead {
  font-size: 13px;
  color: var(--color-text-muted);
  line-height: 21.1px;
  margin: 0;
}
.bento-breakdown-box {
  background: var(--color-surface);
  border-radius: 4px;
  border: 1px solid rgba(219, 194, 176, 0.2);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 14px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.bento-breakdown-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
}
.bento-breakdown-header strong {
  font-family: var(--font-mono);
  font-size: 12px;
  font-weight: 700;
  color: var(--color-text);
}
.bento-breakdown-header span {
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--color-text-muted);
}
.bento-donut-wrap {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 4px 0;
}
.bento-legend-col {
  display: flex;
  flex-direction: column;
  gap: 5.5px;
  flex: 1;
}
.bento-legend-label--danger { color: #b80938; font-family: var(--font-mono); font-size: 13px; }
.bento-legend-label--warn { color: #8d4b00; font-family: var(--font-mono); font-size: 13px; }
.bento-legend-label--safe { color: #006d30; font-family: var(--font-mono); font-size: 13px; }
.bento-legend-val { font-family: var(--font-mono); font-size: 13px; font-weight: 700; color: var(--color-text); }
.bento-alert-pill {
  background: var(--color-surface);
  border-radius: 4px;
  border: 1px solid rgba(219, 194, 176, 0.2);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 10px;
  display: flex;
  align-items: flex-start;
  gap: 10px;
}
.bento-alert-pill strong { font-size: 13px; font-weight: 600; color: var(--color-text); }
.code-pill {
  background: #eaedff;
  color: #b80938;
  font-family: var(--font-mono);
  font-weight: 700;
  font-size: 11px;
  padding: 2px 6px;
  border-radius: 2px;
}
.bento-big-stat {
  display: flex;
  align-items: baseline;
  gap: 8px;
}
.bento-stat-num {
  font-size: 36px;
  font-weight: 800;
  color: var(--color-text);
  line-height: 36px;
  letter-spacing: -0.9px;
}
.bento-stat-sub {
  font-size: 12px;
  font-weight: 500;
  color: var(--color-text-muted);
}
.bento-feed-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding-top: 4px;
}
.bento-feed-item {
  background: var(--color-surface);
  border-radius: 4px;
  border: 1px solid rgba(219, 194, 176, 0.2);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 10px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.bento-feed-text {
  font-family: var(--font-mono);
  font-size: 12px;
  color: var(--color-text);
}
.bento-feed-badge--danger {
  background: rgba(219, 46, 78, 0.2);
  color: #b80938;
  padding: 2px 8px;
  border-radius: 2px;
  font-size: 12px;
  font-weight: 700;
  font-family: var(--font-mono);
}
.bento-feed-badge--safe {
  background: rgba(146, 245, 164, 0.4);
  color: #006d30;
  padding: 2px 8px;
  border-radius: 2px;
  font-size: 12px;
  font-weight: 700;
  font-family: var(--font-mono);
}
.bento-contact-box {
  background: #eaedff;
  border-radius: 4px;
  border: 1px solid rgba(219, 194, 176, 0.2);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 10px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.bento-contact-left {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  font-weight: 500;
  color: var(--color-text);
}
.bento-contact-hotline {
  font-family: var(--font-mono);
  font-size: 13px;
  font-weight: 700;
  color: #8d4b00;
}

/* Informative 3 Cards */
.bottom-features-grid {
  display: flex;
  gap: 16px;
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid rgba(219, 194, 176, 0.2);
  width: 100%;
}
.feature-card {
  flex: 1;
  background: var(--color-card);
  border-radius: 8px;
  border: 1px solid var(--color-border);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.feature-icon-box {
  width: 40px;
  height: 40px;
  background: #e2e7ff;
  border: 1px solid rgba(219, 194, 176, 0.2);
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #131b2e;
}
.feature-card h2 {
  font-size: 16px;
  font-weight: 700;
  color: var(--color-text);
  margin: 0;
}
.feature-card p {
  font-size: 14px;
  color: var(--color-text-muted);
  line-height: 22.4px;
  margin: 0;
}
"""

with open('public/assets/css/components.css', 'r', encoding='utf-8') as f:
    comp = f.read()

# Replace old bento & bottom features definitions with the new refined ones
# Check if old bottom-features-grid exists
comp = re.sub(r'\.bottom-features-grid\s*\{[^}]*\}', '', comp)
comp = re.sub(r'\.bento-card-title\s*\{[^}]*\}', '', comp)
comp = re.sub(r'\.bento-stat-num\s*\{[^}]*\}', '', comp)
comp = re.sub(r'\.bento-contact-box\s*\{[^}]*\}', '', comp)
comp = re.sub(r'\.feature-icon-box\s*\{[^}]*\}', '', comp)
comp = re.sub(r'\.trust-pdp-pill\s*\{[^}]*\}', '', comp)

# Append new styles
comp += "\n" + css_to_append

with open('public/assets/css/components.css', 'w', encoding='utf-8') as f:
    f.write(comp)

res = subprocess.run(['php', 'build_css.php'], capture_output=True, text=True)
print("Build output:", res.stdout.strip())
