import './avatar.css';

const palettes = [
  ['#245c4d', '#e8f3dc'], ['#294e85', '#e0effa'], ['#713e78', '#f0e4f6'],
  ['#963d52', '#fbe6e2'], ['#825020', '#fff1c5'], ['#4e498e', '#eae6fa'],
];

// A stable local pattern. Renaming an account doesn't change its avatar.
export function IdenticonAvatar({ user }) {
  const seed = 'kekoding-avatar-v1:' + String(user?.id ?? user?.email ?? user?.name ?? 'guest');
  let hash = 2166136261;
  for (const character of seed) hash = Math.imul(hash ^ character.codePointAt(0), 16777619) >>> 0;
  const [ink, paper] = palettes[hash % palettes.length];
  let state = hash || 1;
  const cells = [];
  for (let y = 0; y < 5; y++) {
    for (let x = 0; x < 3; x++) {
      state ^= state << 13; state ^= state >>> 17; state ^= state << 5;
      if ((state >>> 0) % 2 || (x === 2 && y === 2)) {
        cells.push(<rect key={x + ':' + y} x={10 + x * 10} y={10 + y * 10} width="10" height="10"/>);
        if (x < 2) cells.push(<rect key={(4 - x) + ':' + y} x={10 + (4 - x) * 10} y={10 + y * 10} width="10" height="10"/>);
      }
    }
  }
  return <svg className="account-identicon" viewBox="0 0 70 70" aria-hidden="true" focusable="false" shapeRendering="crispEdges"><rect width="70" height="70" fill={paper}/><g fill={ink}>{cells}</g></svg>;
}
