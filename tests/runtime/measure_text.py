"""Test-only instrumentation for native/Pyodide ink-bound comparison; never packaged."""
import cft_cairo_renderer as renderer
measurements = []
original_prepare_text = renderer.Painter.prepare_text

def measured_prepare_text(self, text, size, align='center', max_width=None):
    label = original_prepare_text(self, text, size, align, max_width)
    measurements.append({'text': str(text), 'size': label.size,
                         'width_px': (label.right - label.left) * self.w,
                         'height_px': (label.above + label.below) * self.h})
    return label

renderer.Painter.prepare_text = measured_prepare_text
