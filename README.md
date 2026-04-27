# Gravity Flow Step CSS Class

**Contributors:** [Abundant Designs](https://www.abundantdesigns.com)  
**Tags:** gravity forms, gravity flow, merge tags, css, workflow  
**Requires at least:** WordPress 5.8, Gravity Forms, Gravity Flow  
**Requires PHP:** 7.4  
**Stable tag:** 1.0.0  
**License:** GPLv2 or later  
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html

Adds a Gravity Forms merge tag **`{current_step_class}`** that outputs the current [Gravity Flow](https://gravityflow.io) step name (or the entry’s final workflow status when there is no active step) as a **lowercase, underscore-separated** string suitable for HTML `class` attributes.

---

## Description

Gravity Flow exposes rich step names (spaces, mixed case, punctuation). This plugin derives a predictable **CSS-safe** slug from that label so you can target rows, wrappers, or icons in notifications, confirmations, [GravityView](https://www.gravitykit.com/gravityview/) Custom Content, and anywhere else Gravity Forms processes merge tags for a known entry.

**Example**

| Step name (Gravity Flow) | `{current_step_class}` output |
|--------------------------|-------------------------------|
| `Legal Review`           | `legal_review`                |
| `QA - Final`            | `qa_final`                    |
| Workflow ended (`workflow_final_status` = `complete`) | `complete` |

---

## Requirements

- WordPress 5.8 or higher  
- [Gravity Forms](https://www.gravityforms.com/)  
- [Gravity Flow](https://gravityflow.io/)

The plugin does nothing until both Gravity Forms and Gravity Flow are active.

---

## Installation

1. Download or clone this repository.
2. Upload the `gravity-flow-step-css-class` folder to `/wp-content/plugins/`.
3. Activate **Gravity Flow Step CSS Class** in **Plugins → Installed Plugins**.

Or zip the folder and upload via **Plugins → Add New → Upload Plugin**.

---

## Usage

1. Edit a **notification**, **confirmation**, or any text field that supports Gravity Forms merge tags (including GravityView **Custom Content**).
2. Insert **`{current_step_class}`** from the merge tag list (**Current workflow step (CSS class)**), or type it manually.

**HTML example**

```html
<div class="workflow-status {current_step_class}">
  …
</div>
```

The value is passed through `esc_attr()` when replaced.

---

## How the value is built

1. If the entry has a **current Gravity Flow step**, the step’s display name (`get_name()`) is used as the source string.
2. If there is **no current step** but `workflow_final_status` is set and not `pending`, that status string is used (e.g. `complete`, `cancelled`).
3. The source string is normalized: lowercased; spaces, tabs, hyphens, and dots become underscores; any character that is not `a–z`, `0–9`, or `_` is removed; repeated underscores are collapsed; leading/trailing underscores are trimmed.
4. If the result would be empty but a current step exists, a fallback of `step_{id}` is used (numeric feed ID).

---

## Development

- **Version:** see `GF_STEP_CSS_CLASS_VERSION` and the plugin header in `gravity-flow-step-css-class.php`.
- **Text domain:** `gravity-flow-step-css-class`

---

## Changelog

### 1.0.0

- Initial release: `{current_step_class}` merge tag; no shortcode.

---

## Credits

**Author:** [Abundant Designs](https://www.abundantdesigns.com)

---

## License

This plugin is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 2 of the License, or any later version.

Gravity Forms and Gravity Flow are trademarks of their respective owners. This project is not affiliated with or endorsed by Rocketgenius or Steven Henty S.L.
