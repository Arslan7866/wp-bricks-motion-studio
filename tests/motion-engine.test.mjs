import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const {
  DEFAULT_PRESETS,
  SpringSolver,
  MotionEngine,
  computeStaggerDelay,
  computeParallaxOffset
} = require('../assets/js/motion-engine.js');

let passed = 0;

function test(name, fn) {
  fn();
  passed += 1;
  console.log('  [PASS] ' + name);
}

console.log('Running Bricks Motion Studio ES6 Unit Tests...');

test('SpringSolver converges to target for Editorial Spring (underdamped)', () => {
  const s = new SpringSolver({ stiffness: 190, damping: 24, mass: 1.0, initial: 0, target: 1 });
  for (let i = 0; i < 180; i++) {
    s.step(1 / 60);
  }
  assert.equal(s.isSettled(), true);
  assert.equal(s.position, 1);
  assert.equal(s.velocity, 0);
});

test('SpringSolver converges cleanly without overshoot for critically damped Swiss Stagger', () => {
  const s = new SpringSolver({ stiffness: 310, damping: 36, mass: 1.0, initial: 0, target: 100 });
  let maxPos = 0;
  for (let i = 0; i < 180; i++) {
    const pos = s.step(1 / 60);
    if (pos > maxPos) maxPos = pos;
  }
  assert.equal(s.isSettled(), true);
  assert.ok(maxPos <= 100.5, 'Expected minimal/zero overshoot, got ' + maxPos);
  assert.equal(s.position, 100);
});

test('SpringSolver sampleCurve returns normalized monotonic start and settled end', () => {
  const s = new SpringSolver({ stiffness: 220, damping: 26, mass: 1.0 });
  const curve = s.sampleCurve(64, 1.2);
  assert.equal(curve.length, 65);
  assert.equal(curve[0].t, 0);
  assert.equal(curve[0].value, 0);
  assert.ok(Math.abs(curve[curve.length - 1].value - 1) < 0.01);
});

test('computeStaggerDelay multiplies index by staggerMs and respects reduced-motion', () => {
  assert.equal(computeStaggerDelay(0, 75, false), 0);
  assert.equal(computeStaggerDelay(3, 75, false), 225);
  assert.equal(computeStaggerDelay(4, 75, true), 0);
  assert.equal(computeStaggerDelay(-2, 75, false), 0);
});

test('computeParallaxOffset clamps progress and disables offset under reduced-motion', () => {
  assert.equal(computeParallaxOffset(0.5, 0.5, 40, false), 10);
  assert.equal(computeParallaxOffset(3.0, 0.5, 40, false), 20);
  assert.equal(computeParallaxOffset(-2.0, 0.5, 40, false), -20);
  assert.equal(computeParallaxOffset(0.8, 0.5, 40, true), 0);
});

test('MotionEngine switches presets and clamps runtime spring parameters', () => {
  const engine = new MotionEngine({ initialPreset: 'editorial-spring' });
  assert.equal(engine.activePreset.slug, 'editorial-spring');
  assert.equal(Object.keys(DEFAULT_PRESETS).length, 4);

  engine.setPreset('magnetic-parallax');
  assert.equal(engine.stiffness, 260);
  assert.equal(engine.damping, 22);
  assert.equal(engine.isReducedMotion(), false);

  engine.setPreset('reduced-motion');
  assert.equal(engine.isReducedMotion(), true);

  engine.setSpringParams({ stiffness: 9999, damping: -5 });
  assert.equal(engine.stiffness, 800);
  assert.equal(engine.damping, 2);
});

console.log('\nNode ES6 Tests Summary: ' + passed + ' passed, 0 failed.');
