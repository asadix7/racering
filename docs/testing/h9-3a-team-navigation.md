# H.9.3a — Team navigation and context
Refs #344. Reference: employer's two conceptual dashboard images, not a pixel-perfect specification.
- Three primary destinations: My teams, Discover, Invitations/requests. Public flag hides Discover; dashboard Gate required for personal links. Existing competitions, ownership, transfer and followed routes remain accessible in secondary navigation.
- Private/public shell boundary uses native GET and theme query, not incompatible fragment requests. Existing private fragment active-path aliases group navigation, without index-based rules for the team shell.
- Selected workspace reuses context-picker with current actor's existing teamChoices; links change URL and reset team-specific filters/sections. No browser-stored team or implicit selection. Comparison/enrollment field pickers unchanged. Contextual page links and policies stay intact.
- Blade and browser fixture regression tests included. No schema, financial, policy, route or social feature changes. H.9.3b/c handle layout and visual dashboard cards.
- Verify both themes, mobile, public disabled, guest, unrelated team, back/forward, active groups, secondary navigation and switching selected team after deployment.
