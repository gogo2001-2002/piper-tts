import importlib.util
import io
import sys
import types
import wave

class FakeVoice:
    @staticmethod
    def load(path):
        return FakeVoice()
    def synthesize(self, text, wav, speaker_id=0):
        wav.setnchannels(1)
        wav.setsampwidth(2)
        wav.setframerate(22050)
        wav.writeframes(b'\x00\x00' * 100)

sys.modules['piper'] = types.SimpleNamespace(PiperVoice=FakeVoice)
spec = importlib.util.spec_from_file_location('multivoice', __file__.replace('test_server.py', 'server.py'))
server = importlib.util.module_from_spec(spec)
spec.loader.exec_module(server)
server.get_voice = lambda voice_id: FakeVoice()
with server.app.test_client() as client:
    assert len(client.get('/voices').json) == 2
    for voice in ['thorsten', 'eva_k']:
        response = client.get('/', query_string={'text': 'Hallo', 'voice': voice})
        assert response.status_code == 200 and response.headers['X-Piper-Voice'] == voice
        with wave.open(io.BytesIO(response.data)) as wav:
            assert wav.getnchannels() == 1
    assert client.get('/', query_string={'text': 'Hallo', 'voice': 'invalid'}).status_code == 400
    assert client.get('/').status_code == 400
    assert client.post('/prepare?voice=eva_k').json['ready']
print('Route tests OK (mock voice)')
