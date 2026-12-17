import json, numpy as np, tensorflow as tf
from PIL import Image

# Wajib: definisikan layer custom ini sebelum load_model (khusus ResNet50)
@tf.keras.utils.register_keras_serializable(package='uap')
class ResNetPreprocess(tf.keras.layers.Layer):
    def call(self, x):
        return tf.keras.applications.resnet50.preprocess_input(x)

model = tf.keras.models.load_model('MobileNetV2.keras')   # atau ResNet50.keras
classes = json.load(open('class_names.json'))['classes']

img = Image.open('contoh.jpeg').convert('RGB').resize((224, 224))
x = np.expand_dims(np.array(img, dtype='float32'), 0)      # TANPA /255, preprocessing sudah di dalam model
p = model.predict(x)[0]
print(classes[p.argmax()], float(p.max()))
