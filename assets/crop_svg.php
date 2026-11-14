<?php
function renderCropVisual($category, $imagePath = null, $altText = 'Crop') {
    if (!empty($imagePath) && file_exists($imagePath)) {
        return '<img src="' . htmlspecialchars($imagePath) . '" alt="' . htmlspecialchars($altText) . '">';
    }

    switch ($category) {
        case 'Cereals':
            return '<div style="width:100%;height:100%;background:linear-gradient(135deg,#fef08a,#eab308);display:flex;flex-direction:column;align-items:center;justify-content:center;">
                <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                    <ellipse cx="32" cy="30" rx="12" ry="22" fill="#facc15" stroke="#854d0e" stroke-width="2.5"/>
                    <path d="M20 34C14 38 14 50 26 54C24 44 24 38 20 34Z" fill="#16a34a" stroke="#14532d" stroke-width="2"/>
                    <path d="M44 34C50 38 50 50 38 54C40 44 40 38 44 34Z" fill="#16a34a" stroke="#14532d" stroke-width="2"/>
                </svg>
                <span style="font-size:0.75rem;font-weight:700;color:#713f12;margin-top:4px;">CEREALS & GRAINS</span>
            </div>';

        case 'Legumes':
            return '<div style="width:100%;height:100%;background:linear-gradient(135deg,#fecdd3,#e11d48);display:flex;flex-direction:column;align-items:center;justify-content:center;">
                <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                    <ellipse cx="25" cy="28" rx="8" ry="12" transform="rotate(-25 25 28)" fill="#9f1239" stroke="#fff" stroke-width="2"/>
                    <ellipse cx="40" cy="36" rx="8" ry="12" transform="rotate(20 40 36)" fill="#881337" stroke="#fff" stroke-width="2"/>
                </svg>
                <span style="font-size:0.75rem;font-weight:700;color:#fff;margin-top:4px;">LEGUMES & PULSES</span>
            </div>';

        case 'Tubers':
            return '<div style="width:100%;height:100%;background:linear-gradient(135deg,#fed7aa,#d97706);display:flex;flex-direction:column;align-items:center;justify-content:center;">
                <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                    <ellipse cx="30" cy="34" rx="16" ry="11" transform="rotate(-15 30 34)" fill="#b45309" stroke="#78350f" stroke-width="2.5"/>
                    <ellipse cx="41" cy="25" rx="11" ry="8" transform="rotate(15 41 25)" fill="#d97706" stroke="#78350f" stroke-width="2.5"/>
                </svg>
                <span style="font-size:0.75rem;font-weight:700;color:#78350f;margin-top:4px;">ROOTS & TUBERS</span>
            </div>';

        default:
            return '<div style="width:100%;height:100%;background:linear-gradient(135deg,#bbf7d0,#16a34a);display:flex;flex-direction:column;align-items:center;justify-content:center;">
                <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                    <circle cx="32" cy="36" r="15" fill="#ef4444" stroke="#991b1b" stroke-width="2.5"/>
                    <path d="M32 21L26 15M32 21L38 15M32 21V13" stroke="#14532d" stroke-width="2.5" stroke-linecap="round"/>
                </svg>
                <span style="font-size:0.75rem;font-weight:700;color:#fff;margin-top:4px;">FRESH HORTICULTURE</span>
            </div>';
    }
}
?>