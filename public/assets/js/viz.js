/* Chart.js + Mermaid brand defaults */
(function () {
  const css = (v) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();
  window.TFLViz = {
    palette: ['#1F51C6', '#EC8F10', '#7C3AED', '#059669', '#0284C7', '#E11D48', '#64748B'],
    apply() {
      if (!window.Chart) return;
      Chart.defaults.font.family = 'Jakarta, system-ui, sans-serif';
      Chart.defaults.font.size = 12;
      Chart.defaults.color = css('--muted');
      Chart.defaults.borderColor = css('--border');
      Chart.defaults.plugins.legend.labels.usePointStyle = true;
      Chart.defaults.plugins.legend.labels.boxWidth = 8;
      Chart.defaults.plugins.tooltip.backgroundColor = '#0B1640';
      Chart.defaults.plugins.tooltip.padding = 10;
      Chart.defaults.plugins.tooltip.cornerRadius = 10;
      Chart.defaults.maintainAspectRatio = false;
    },
    gradient(ctx, c1, c2) { const g = ctx.createLinearGradient(0, 0, 0, ctx.canvas.height); g.addColorStop(0, c1); g.addColorStop(1, c2); return g; },
  };
  TFLViz.apply();
  if (window.mermaid) {
    const dark = document.documentElement.dataset.theme === 'dark';
    mermaid.initialize({
      startOnLoad: true, securityLevel: 'strict', theme: 'base',
      flowchart: { curve: 'basis', htmlLabels: true, padding: 14 },
      themeVariables: {
        fontFamily: 'Jakarta, system-ui, sans-serif', fontSize: '14px',
        primaryColor: dark ? '#142452' : '#EEF3FF', primaryBorderColor: '#1F51C6', primaryTextColor: dark ? '#E7ECF7' : '#0F172A',
        secondaryColor: dark ? '#2A1E0B' : '#FFF6E8', secondaryBorderColor: '#EC8F10', tertiaryColor: dark ? '#0F1833' : '#ffffff',
        lineColor: '#8EAAF0', textColor: dark ? '#E7ECF7' : '#0F172A', clusterBkg: dark ? '#0F1833' : '#F8FAFE', clusterBorder: '#DCE6FD',
        edgeLabelBackground: dark ? '#0F1833' : '#ffffff', nodeBorder: '#1F51C6',
      },
    });
  }
})();
