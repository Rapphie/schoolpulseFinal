import joblib
import numpy as np
import os

MODEL_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'models')

for fname in ['student_table1_new.joblib', 'student_table3_new.joblib']:
    path = os.path.join(MODEL_DIR, fname)
    print(f"{'='*80}")
    print(f"FILE: {fname}")
    print(f"Size: {os.path.getsize(path):,} bytes")
    print(f"{'='*80}")

    data = joblib.load(path)
    print(f"\nType: {type(data)}")

    if isinstance(data, dict):
        print(f"\nKeys ({len(data)}):")
        for k, v in data.items():
            vtype = type(v).__name__
            if hasattr(v, 'shape'):
                print(f"  '{k}' -> {vtype}  shape={v.shape}")
            elif isinstance(v, list):
                print(f"  '{k}' -> list  len={len(v)}  first={v[:3]}")
            elif isinstance(v, dict):
                print(f"  '{k}' -> dict  keys={list(v.keys())[:10]}")
            else:
                printable = str(v)[:200]
                print(f"  '{k}' -> {vtype}  value={printable}")

        model = data.get('model') or data.get('classifier')
        best_features = data.get('top_feat') or data.get('best_features') or data.get('features')
        le = data.get('label_encoders') or data.get('encoders')
        config = data.get('config')
        threshold = data.get('threshold_val') or data.get('threshold')
    else:
        print(f"Direct object (not dict): {data}")
        model = data
        best_features = None
        le = None
        config = None
        threshold = None

    if threshold is not None:
        print(f"\n>>> THRESHOLD: {threshold}")

    if best_features is not None:
        if isinstance(best_features, list):
            print(f"\n>>> TOP FEATURES ({len(best_features)}):")
            for f in best_features:
                print(f"    {f}")
        elif hasattr(best_features, 'tolist'):
            flist = best_features.tolist()
            print(f"\n>>> TOP FEATURES ({len(flist)}):")
            for f in flist:
                print(f"    {f}")

    if config is not None:
        print(f"\n>>> CONFIG:")
        for k, v in config.items() if isinstance(config, dict) else [('value', config)]:
            print(f"    {k}: {v}")

    if model is not None:
        print(f"\n>>> MODEL TYPE: {type(model).__name__}")
        print(f"    Model attrs: {[a for a in dir(model) if not a.startswith('_') and a.endswith('_')]}")

        classes_ = getattr(model, 'classes_', None)
        if classes_ is not None:
            print(f"    Classes: {classes_.tolist()}")

        n_features = None
        for attr in ['n_features_in_', 'n_features_']:
            nf = getattr(model, attr, None)
            if nf is not None:
                n_features = nf
                break
        print(f"    Expected features: {n_features}")

        if best_features is not None and n_features is not None:
            actual_flen = len(best_features) if isinstance(best_features, list) else len(best_features.tolist())
            if actual_flen != n_features:
                print(f"    !! MISMATCH: top_feat has {actual_flen} features, model expects {n_features}")

        dummy = np.random.rand(1, n_features) if n_features else None
        if dummy is not None:
            try:
                proba = model.predict_proba(dummy)
                print(f"\n>>> SAMPLE predict_proba(shape=({1},{n_features})):")
                print(f"    Output shape: {proba.shape}")
                print(f"    Output dtype: {proba.dtype}")
                print(f"    Output: {proba.tolist()}")
            except Exception as e:
                print(f"    predict_proba FAILED: {e}")
                try:
                    pred = model.predict(dummy)
                    print(f"\n>>> SAMPLE predict output shape: {pred.shape}")
                    print(f"    Output: {pred.tolist()}")
                except Exception as e2:
                    print(f"    predict also FAILED: {e2}")

    print()
