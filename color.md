# Theme Colors

## Primary Color: Custom Green Theme

### Custom Tailwind CSS Classes

| Color Name      | Hex Code | Tailwind Class          | Usage                    |
| --------------- | -------- | ----------------------- | ------------------------ |
| custom--color-1 | #235402  | text-custom-color-1     | Primary buttons, accents |
| custom--color-2 | #386424  | bg-custom-color-2       | Main primary color       |
| custom--color-3 | #77966b  | hover:bg-custom-color-3 | Hover states             |
| custom--color-4 | #b9c9b3  | bg-custom-color-4       | Light backgrounds        |
| custom--color-5 | #8da783  | bg-custom-color-5       | Subtle highlights        |
| custom--color-6 | #EF4444  | text-custom-color-6     | Hot/deal badges          |
| custom--color-7 | #DC2626  | hover:to-custom-color-7 | Hover gradient end       |

---

## Usage Guidelines

### Primary Buttons

```html
<button
  class="bg-custom-color-2 text-white hover:bg-custom-color-3 ..."
></button>
```

### Links

```html
<a class="text-custom-color-2 hover:text-custom-color-3 ..."></a>
```

### Focus States

```html
<input
  class="focus:ring-2 focus:ring-custom-color-2 focus:border-transparent ..."
/>
```

### Light Backgrounds

```html
<div class="bg-custom-color-4 ..."></div>
```

### Subtle Highlights

```html
<span class="bg-custom-color-5 ..."></span>
```

### Hot/Deal Badges

```html
<span class="bg-custom-color-6 text-white ..."></span>
```

### Cards/Containers

```html
<div class="bg-white rounded-lg shadow-md ..."></div>
```

---

## Tailwind Configuration

Add this configuration to enable custom colors in Tailwind CDN:

```html
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          "custom-color-1": "#235402",
          "custom-color-2": "#386424",
          "custom-color-3": "#77966b",
          "custom-color-4": "#b9c9b3",
          "custom-color-5": "#8da783",
          "custom-color-6": "#EF4444",
          "custom-color-7": "#DC2626",
        },
      },
    },
  };
</script>
```

---

## Important Notes

1. **Model UI TailwindCSS cannot be changed** - Keep all Tailwind classes as-is except for color changes
2. **Flash Messages** use theme colors for consistency
3. **Use custom-color-2 as primary** for all main actions
4. **Use custom-color-1 for text** links and accents
5. **Use custom-color-3 for hover states** on interactive elements
6. **Use custom-color-6 for alerts/errors** - red for hot deals and errors
